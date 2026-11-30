<?php

namespace App\Models;

use App\Services\Payments\XenditPayments;
use App\Services\RefundService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Transaction extends Model
{
    use LogsActivity;

    protected $table = 'transactions';

    public function refundRequests(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(RefundRequest::class, 'refundable')->latest('id');
    }

    // Audit perubahan status & refund (tanpa payload pembayaran)
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('transaksi')
            ->logOnly(['status', 'amount', 'paid_amount', 'refund_amount', 'refund_reference'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'policy_snapshot',
        'payment_channel', 'xendit_payment_request_id', 'payment_action',
        'akun_game_id',
        'user_id',
        'transaction_id',
        'amount',
        'status',
        'payment_method',
        'payment_link',
        'paid_at',
        'credentials_viewed_at',
        'payment_details',
        'expired_at',
        'xendit_invoice_id',
        'paid_amount',
        'currency',
        'price_snapshot',
        'status_before_refund',
        'refund_amount',
        'refund_reason',
        'refund_reference',
        'refund_requested_at',
        'refunded_at',
        'refunded_by',
    ];

    protected $casts = [
        'payment_details' => 'array',
        'payment_action' => 'array',
        'price_snapshot' => 'array',
        'policy_snapshot' => 'array',
        'paid_at' => 'datetime',
        'credentials_viewed_at' => 'datetime',
        'expired_at' => 'datetime',
        'amount' => 'integer',
        'paid_amount' => 'integer',
        'cost_at_sale' => 'integer',
        'cost_is_estimate' => 'boolean',
        'refund_amount' => 'integer',
        'refund_requested_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    // Status yang masih boleh menerima pembayaran (pembayaran terlambat tetap dicatat)
    public const PAYABLE_STATUSES = ['pending', 'expired', 'cancelled'];

    // Relasi ke AkunGame
    public function akunGame(): BelongsTo
    {
        return $this->belongsTo(AkunGame::class, 'akun_game_id');
    }

    // Relasi ke User (pembeli)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Cek status transaksi
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired';
    }

    // Scope untuk transaksi yang sudah dibayar
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    // Scope untuk transaksi pending
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    // Ambil ID invoice Xendit dari payment_details (kompatibel data lama double-encode)
    public function getXenditInvoiceId(): ?string
    {
        if ($this->xendit_invoice_id) {
            return $this->xendit_invoice_id;
        }

        $details = $this->payment_details;

        if (is_string($details)) {
            $details = json_decode($details, true);
        }
        if (is_string($details)) {
            $details = json_decode($details, true);
        }

        return is_array($details) ? ($details['id'] ?? null) : null;
    }

    /**
     * Catat pembayaran terverifikasi (PAY-04/05). Atomik + idempotent.
     *
     * $payment: data tervalidasi dari webhook/API (paid_amount, currency, payment_method, paid_at, payment_details).
     * Return: 'paid' | 'already_paid' | 'exception' (akun sudah terjual → refund otomatis) | 'ignored'.
     */
    public function markPaid(array $payment = []): string
    {
        $outcome = 'ignored';

        DB::transaction(function () use ($payment, &$outcome) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (! $fresh) {
                return;
            }
            if ($fresh->status === 'paid') {
                $outcome = 'already_paid';
                return;
            }
            if ($fresh->status === 'exception') {
                // Pengiriman ulang webhook dapat melanjutkan refund jika proses sebelumnya terhenti.
                DB::afterCommit(fn () => RefundService::autoApproveException($fresh));
                $outcome = 'exception';

                return;
            }
            if (! in_array($fresh->status, self::PAYABLE_STATUSES, true)) {
                \Log::warning('Pembayaran diabaikan: status transaksi tidak bisa menerima pembayaran', [
                    'transaction_id' => $fresh->transaction_id,
                    'status' => $fresh->status,
                ]);
                return;
            }

            $updates = array_filter([
                'paid_amount' => $payment['paid_amount'] ?? null,
                'currency' => $payment['currency'] ?? null,
                'payment_method' => $payment['payment_method'] ?? null,
                'payment_details' => $payment['payment_details'] ?? null,
            ], fn ($v) => $v !== null);
            $updates['paid_at'] = $payment['paid_at'] ?? $fresh->paid_at ?? now();

            $akun = AkunGame::whereKey($fresh->akun_game_id)->lockForUpdate()->first();

            // Akun tidak tersedia. Catat pembayaran sebelum menjalankan refund otomatis.
            $fromPreviousSale = $akun?->secured_at && $fresh->created_at?->lt($akun->secured_at);
            if (! $akun || $akun->status === 'sold' || $akun->quarantined_at || $fromPreviousSale) {
                $fresh->update($updates + ['status' => 'exception']);
                \Log::warning('Pembayaran terlambat: akun tidak tersedia → exception', [
                    'transaction_id' => $fresh->transaction_id,
                    'akun_id' => $fresh->akun_game_id,
                ]);
                DB::afterCommit(fn () => RefundService::autoApproveException($fresh));
                $outcome = 'exception';

                return;
            }

            // Modal lama bisa negatif karena harga_beli masih memakai kolom signed.
            $fresh->cost_at_sale = $akun->harga_beli >= 0 ? $akun->harga_beli : null;
            $fresh->cost_is_estimate = false;
            $fresh->update($updates + ['status' => 'paid']);
            $akun->update([
                'status' => 'sold',
                'sold_at' => $akun->sold_at ?? now(),
            ]);

            // Transaksi pending lain untuk akun yang sama tidak bisa diproses lagi; invoicenya dimatikan setelah commit
            $others = self::where('akun_game_id', $fresh->akun_game_id)
                ->where('id', '!=', $fresh->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->get();
            foreach ($others as $other) {
                $other->update(['status' => 'expired']);
                XenditPayments::cancelAfterCommit($other->xendit_payment_request_id, $other->getXenditInvoiceId());
            }

            $outcome = 'paid';
        });

        $this->refresh();

        if ($outcome === 'paid') {
            DB::afterCommit(fn () => \App\Services\OrderNotifier::transactionPaid($this));
        }

        return $outcome;
    }

    // Expire semua transaksi pending yang melewati batas waktu. Return jumlah yang di-expire.
    public static function expireStalePending(): int
    {
        $ids = self::where('status', 'pending')
            ->where(function ($query) {
                $query->where('expired_at', '<=', now())
                    ->orWhereNull('expired_at');
            })
            ->pluck('id');

        $count = 0;

        foreach ($ids as $id) {
            $transaction = self::find($id);
            if ($transaction && $transaction->markExpired()) {
                $count++;
            }
        }

        return $count;
    }

    // Tandai kedaluwarsa ('expired') atau dibatalkan pembeli ('cancelled') + lepas kunci akun
    public function markExpired(string $status = 'expired'): bool
    {
        $expired = false;

        DB::transaction(function () use (&$expired, $status) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (!$fresh || $fresh->status !== 'pending') {
                return;
            }

            $fresh->update(['status' => $status]);
            $fresh->releaseAkunLock();
            XenditPayments::cancelAfterCommit(
                $fresh->xendit_payment_request_id,
                $status === 'cancelled' ? $fresh->getXenditInvoiceId() : null,
            );

            $expired = true;
        });

        if ($expired) {
            $this->refresh();
        }

        return $expired;
    }

    // Kembalikan akun ke 'ready' jika tidak ada transaksi aktif lagi
    protected function releaseAkunLock(): void
    {
        $akun = AkunGame::whereKey($this->akun_game_id)->lockForUpdate()->first();

        if (!$akun || $akun->status !== 'pending') {
            return;
        }

        $hasActive = self::where('akun_game_id', $akun->id)
            ->where(function ($q) {
                $q->where('status', 'paid')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'pending')
                            ->where('expired_at', '>', now());
                    });
            })
            ->exists();

        if (!$hasActive) {
            $akun->update(['status' => 'ready']);
        }
    }
}