<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'akun_game_id',
        'user_id',
        'transaction_id',
        'amount',
        'status',
        'payment_method',
        'payment_link',
        'paid_at',
        'payment_details',
        'expired_at'
    ];

    protected $casts = [
        'payment_details' => 'array',
        'paid_at' => 'datetime',
        'expired_at' => 'datetime',
        'amount' => 'integer'
    ];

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
        $details = $this->payment_details;

        if (is_string($details)) {
            $details = json_decode($details, true);
        }
        if (is_string($details)) {
            $details = json_decode($details, true);
        }

        return is_array($details) ? ($details['id'] ?? null) : null;
    }

    // Tandai lunas + akun terjual (aman terhadap race condition)
    public function markPaid(array $payload = []): bool
    {
        $paid = false;

        DB::transaction(function () use ($payload, &$paid) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (!$fresh || $fresh->status === 'paid') {
                return;
            }

            $updates = [
                'status' => 'paid',
                'paid_at' => $fresh->paid_at ?? now(),
            ];
            if ($payload) {
                $updates['payment_details'] = $payload;
            }

            $fresh->update($updates);

            $akun = AkunGame::whereKey($fresh->akun_game_id)->lockForUpdate()->first();

            if ($akun && $akun->status !== 'sold') {
                $akun->update([
                    'status' => 'sold',
                    'sold_at' => $akun->sold_at ?? now(),
                ]);
            } elseif ($akun) {
                \Log::warning('Akun sudah sold saat menerima pembayaran', [
                    'akun_id' => $akun->id,
                    'transaction_id' => $fresh->transaction_id,
                ]);
            }

            // Transaksi pending lain untuk akun yang sama sudah tidak bisa diproses
            self::where('akun_game_id', $fresh->akun_game_id)
                ->where('id', '!=', $fresh->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            $paid = true;
        });

        if ($paid) {
            $this->refresh();
        }

        return $paid;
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

    // Tandai kedaluwarsa/batal + lepas kunci akun
    public function markExpired(): bool
    {        $expired = false;

        DB::transaction(function () use (&$expired) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (!$fresh || $fresh->status !== 'pending') {
                return;
            }

            $fresh->update(['status' => 'expired']);
            $fresh->releaseAkunLock();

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