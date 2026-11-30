<?php

namespace App\Models;

use App\Services\Payments\XenditPayments;
use App\Services\RefundService;
use App\Support\StoreSettings;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Phase 3 / JOK-01..05. Pembayaran (payment_status) terpisah dari pengerjaan (status).
 * Semua perubahan status lewat transition()/markPaid()/markPaymentClosed(): terkunci (lockForUpdate),
 * divalidasi terhadap ALLOWED dan dicatat di joki_order_events.
 */
class JokiOrder extends Model
{
    use LogsActivity;

    public const ACTIVE_ASSIGNMENT_STATUSES = ['assigned', 'in_progress', 'awaiting_confirmation', 'disputed'];
    public const ESTIMABLE_STATUSES = ['queued', 'assigned', 'in_progress'];

    public const PAYMENT_TIMEOUT_MINUTES = 5; // keputusan owner 2026-11-29 (sebelumnya 10)
    public const AUTO_COMPLETE_DAYS = 3; // keputusan owner 2026-11-27

    // Pembayaran yang masih boleh diterima (pembayaran terlambat tetap dicatat & order diproses)
    public const PAYABLE = ['pending', 'expired', 'cancelled'];

    // Transisi pengerjaan yang sah (dari → ke). 'queued' hanya dari pembayaran terverifikasi.
    public const ALLOWED = [
        'waiting_payment' => ['cancelled'],
        'queued' => ['assigned', 'cancelled'],
        // 'queued' dari assigned/in_progress = penjoki melepas order (kembali ke antrean)
        'assigned' => ['assigned', 'in_progress', 'queued', 'cancelled'],
        'in_progress' => ['in_progress', 'awaiting_confirmation', 'queued', 'cancelled'],
        'awaiting_confirmation' => ['completed', 'disputed', 'in_progress', 'cancelled'],
        'disputed' => ['in_progress', 'completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    // Ambang peringatan: penjoki yang melepas order sebanyak ini dalam RELEASE_WINDOW_DAYS hari ditandai di rekap admin
    public const RELEASE_WARNING_COUNT = 3;
    public const RELEASE_WINDOW_DAYS = 30;

    public const STATUS_LABELS = [
        'waiting_payment' => 'Menunggu Pembayaran',
        'queued' => 'Dalam Antrean',
        'assigned' => 'Sudah Ditugaskan',
        'in_progress' => 'Sedang Dikerjakan',
        'awaiting_confirmation' => 'Menunggu Konfirmasi',
        'completed' => 'Selesai',
        'disputed' => 'Komplain',
        'cancelled' => 'Dibatalkan',
    ];

    public const PAYMENT_LABELS = [
        'pending' => 'Belum Dibayar',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'refund_pending' => 'Proses Refund',
        'refunded' => 'Sudah Direfund',
    ];

    protected $fillable = [
        'policy_snapshot',
        'payment_channel', 'xendit_payment_request_id', 'payment_action',
        'order_number', 'user_id', 'list_joki_id', 'assigned_user_id', 'service_snapshot', 'game_user_id', 'notes',
        'amount', 'currency', 'payment_status', 'xendit_invoice_id', 'payment_link', 'payment_method', 'paid_amount',
        'paid_at', 'expired_at', 'payment_details', 'status', 'awaiting_confirmation_at', 'completed_at',
        'cancelled_at', 'cancel_reason', 'dispute_reason', 'refund_amount', 'refund_reference', 'refunded_at', 'refunded_by',
        'progress_percent',
    ];

    protected $casts = [
        'service_snapshot' => 'array',
        'policy_snapshot' => 'array',
        'payment_details' => 'array',
        'payment_action' => 'array',
        'amount' => 'integer',
        'paid_amount' => 'integer',
        'refund_amount' => 'integer',
        'paid_at' => 'datetime',
        'estimated_start_at' => 'datetime',
        'estimated_finish_at' => 'datetime',
        'progress_percent' => 'integer',
        'expired_at' => 'datetime',
        'awaiting_confirmation_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('joki')
            ->logOnly(['status', 'payment_status', 'assigned_user_id', 'amount', 'paid_amount', 'refund_amount', 'refund_reference'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ListJoki::class, 'list_joki_id')->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(JokiOrderEvent::class)->orderBy('id');
    }

    public function refundRequests(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(RefundRequest::class, 'refundable')->latest('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    // JOK-03: pengelola (admin) melihat & mengatur semua order
    public function isManagedBy(User $user): bool
    {
        return $user->can('update joki/orders');
    }

    // Penjoki hanya order yang ditugaskan kepadanya
    public function isWorkableBy(User $user): bool
    {
        return $this->isManagedBy($user)
            || ($this->assigned_user_id === $user->id && $user->can('read joki/orders') && ! $user->isJokiBanned());
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->user_id === $user->id || $this->isWorkableBy($user);
    }

    public function scopeOverdueEstimate(Builder $query): Builder
    {
        return $query->where('payment_status', 'paid')->where(function (Builder $query) {
            $query->where(fn (Builder $waiting) => $waiting->whereIn('status', ['queued', 'assigned'])
                ->where('estimated_start_at', '<', now()))
                ->orWhere(fn (Builder $working) => $working->where('status', 'in_progress')
                    ->where('estimated_finish_at', '<', now()));
        });
    }

    public function isEstimateOverdue(): bool
    {
        if ($this->payment_status !== 'paid') {
            return false;
        }

        return match ($this->status) {
            'queued', 'assigned' => $this->estimated_start_at?->isPast() ?? false,
            'in_progress' => $this->estimated_finish_at?->isPast() ?? false,
            default => false,
        };
    }

    public function canUpdateEstimate(): bool
    {
        return $this->payment_status === 'paid' && in_array($this->status, self::ESTIMABLE_STATUSES, true);
    }

    public function canTransitionTo(string $to): bool
    {
        return in_array($to, self::ALLOWED[$this->status] ?? [], true);
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'JOKI-' . now()->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        } while (self::where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Ubah status pengerjaan secara atomik. $changes = kolom tambahan (mis. assigned_user_id).
     * Melempar DomainException bila transisi tidak sah (mis. status sudah berubah oleh orang lain).
     */
    public function transition(string $to, ?User $actor, ?string $note = null, array $changes = [], string $type = 'status', ?string $attachment = null): self
    {
        $event = null;

        DB::transaction(function () use ($to, $actor, $note, $changes, $type, $attachment, &$event) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            $canManageRefundCancellation = $to === 'cancelled' && $actor?->can('update finance/refunds');
            if ((! $actor || ! $fresh->isManagedBy($actor)) && ! $canManageRefundCancellation && RefundService::openFor($fresh, lock: true)) {
                throw new DomainException('Pesanan sedang dalam proses refund');
            }

            if (! $fresh->canTransitionTo($to)) {
                throw new DomainException("Status order tidak bisa diubah dari {$fresh->statusLabel()} ke " . (self::STATUS_LABELS[$to] ?? $to) . '.');
            }

            $from = $fresh->status;
            $timestamps = match ($to) {
                'awaiting_confirmation' => ['awaiting_confirmation_at' => now()],
                'completed' => ['completed_at' => now()],
                'cancelled' => ['cancelled_at' => now()],
                default => [],
            };

            // worker_id = penjoki yang memegang order SEBELUM perubahan (untuk indikator pelanggaran)
            $worker = $fresh->assigned_user_id;
            $fresh->update(['status' => $to] + $timestamps + $changes);
            $event = $fresh->events()->create([
                'user_id' => $actor?->id, 'worker_id' => $worker, 'type' => $type, 'from_status' => $from, 'to_status' => $to,
                'note' => $note, 'attachment_path' => $attachment,
            ]);
        });

        $this->refresh();
        DB::afterCommit(function () use ($event) {
            try {
                \App\Services\JokiViolationMonitor::check($event);
            } catch (\Throwable $e) {
                \Log::error('Gagal memeriksa indikator pelanggaran penjoki', ['order_id' => $this->id, 'error' => $e->getMessage()]);
            }

            \App\Services\OrderNotifier::jokiEvent($this, $event);
        });

        return $this;
    }

    /**
     * JOK-02: catat pembayaran terverifikasi (webhook / cek API). Atomik + idempotent.
     * Return: 'paid' | 'already_paid' | 'ignored'.
     */
    public function markPaid(array $payment = []): string
    {
        $outcome = 'ignored';
        $event = null;

        DB::transaction(function () use ($payment, &$outcome, &$event) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (! $fresh) {
                return;
            }
            if ($fresh->payment_status === 'paid' || $fresh->paid_at) {
                $outcome = 'already_paid';
                return;
            }
            if (! in_array($fresh->payment_status, self::PAYABLE, true)) {
                \Log::warning('Pembayaran joki diabaikan: status pembayaran tidak bisa menerima pembayaran', [
                    'order_number' => $fresh->order_number, 'payment_status' => $fresh->payment_status,
                ]);
                return;
            }

            $from = $fresh->status;
            $fresh->update(array_filter([
                'paid_amount' => $payment['paid_amount'] ?? null,
                'currency' => $payment['currency'] ?? null,
                'payment_method' => $payment['payment_method'] ?? null,
                'payment_details' => $payment['payment_details'] ?? null,
            ], fn ($v) => $v !== null) + [
                'payment_status' => 'paid',
                'paid_at' => $payment['paid_at'] ?? now(),
                // Pembayaran terlambat atas order yang sudah ditutup karena belum bayar → tetap diproses
                'status' => 'queued',
                'cancelled_at' => null,
                'cancel_reason' => null,
            ]);
            $event = $fresh->events()->create([
                'type' => 'payment', 'from_status' => $from, 'to_status' => 'queued',
                'note' => 'Pembayaran diterima' . (! empty($payment['payment_method']) ? ' via ' . $payment['payment_method'] : '') . '.',
            ]);

            $outcome = 'paid';
        });

        $this->refresh();
        if ($outcome === 'paid') {
            \App\Services\OrderNotifier::jokiEvent($this, $event);
        }

        return $outcome;
    }

    // Tutup order yang belum dibayar: kedaluwarsa ('expired') atau dibatalkan pembeli ('cancelled')
    public function markPaymentClosed(string $paymentStatus = 'expired', ?User $actor = null): bool
    {
        $closed = false;

        DB::transaction(function () use ($paymentStatus, $actor, &$closed) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->first();

            if (! $fresh || $fresh->payment_status !== 'pending') {
                return;
            }

            $note = $paymentStatus === 'expired' ? 'Batas waktu pembayaran habis.' : 'Dibatalkan pembeli sebelum membayar.';
            $fresh->update([
                'payment_status' => $paymentStatus, 'status' => 'cancelled',
                'cancelled_at' => now(), 'cancel_reason' => $note,
            ]);
            $fresh->events()->create([
                'user_id' => $actor?->id, 'type' => 'payment', 'from_status' => 'waiting_payment',
                'to_status' => 'cancelled', 'note' => $note,
            ]);
            XenditPayments::cancelAfterCommit(
                $fresh->xendit_payment_request_id,
                $paymentStatus === 'cancelled' ? $fresh->xendit_invoice_id : null,
            );
            $closed = true;
        });

        if ($closed) {
            $this->refresh();
        }

        return $closed;
    }

    public static function expireStalePayments(): int
    {
        $count = 0;

        self::where('payment_status', 'pending')
            ->where(fn ($q) => $q->where('expired_at', '<=', now())->orWhereNull('expired_at'))
            ->pluck('id')
            ->each(function ($id) use (&$count) {
                if (self::find($id)?->markPaymentClosed('expired')) {
                    $count++;
                }
            });

        return $count;
    }

    // Tanpa respons pembeli, order otomatis selesai setelah batas konfirmasi.
    public static function autoCompleteStale(): int
    {
        $count = 0;

        $days = (int) StoreSettings::get('rules.joki_auto_complete_days');

        self::where('status', 'awaiting_confirmation')
            ->where('awaiting_confirmation_at', '<=', now()->subDays($days))
            ->pluck('id')
            ->each(function ($id) use (&$count, $days) {
                try {
                    self::find($id)?->transition('completed', null, "Selesai otomatis: tidak ada konfirmasi/komplain dalam {$days} hari.");
                    $count++;
                } catch (DomainException) {
                    // status sudah berubah (mis. customer komplain bersamaan) → lewati
                }
            });

        return $count;
    }

    // Batalkan order yang sudah dibayar (hanya admin) → refund manual diproses admin
    public function cancelByAdmin(User $admin, string $reason): self
    {
        DB::transaction(function () use ($admin, $reason) {
            $this->transition('cancelled', $admin, $reason, ['cancel_reason' => $reason]);

            $fresh = self::whereKey($this->id)->lockForUpdate()->first();
            if ($fresh->payment_status === 'paid') {
                $fresh->update(['payment_status' => 'refund_pending']);
                $fresh->events()->create(['user_id' => $admin->id, 'type' => 'refund', 'note' => 'Menunggu refund manual.']);
            }
        });

        return $this->refresh();
    }

    public function confirmRefund(User $admin, int $amount, string $reference): self
    {
        DB::transaction(function () use ($admin, $amount, $reference) {
            $fresh = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($fresh->payment_status !== 'refund_pending') {
                throw new DomainException('Order ini tidak sedang menunggu refund.');
            }
            if ($amount < 1 || $amount > (int) ($fresh->paid_amount ?? $fresh->amount)) {
                throw new DomainException('Nominal refund tidak valid.');
            }

            $fresh->update([
                'payment_status' => 'refunded', 'refund_amount' => $amount, 'refund_reference' => $reference,
                'refunded_at' => now(), 'refunded_by' => $admin->id,
            ]);
            $fresh->events()->create([
                'user_id' => $admin->id, 'type' => 'refund',
                'note' => 'Refund Rp ' . number_format($amount, 0, ',', '.') . ' selesai (ref: ' . $reference . ').',
            ]);
        });

        return $this->refresh();
    }
}
