<?php

namespace App\Models;

use App\Support\StoreSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Pengajuan refund untuk order joki atau pembelian akun.
 * Alur: requested → approved → completed, atau requested → rejected.
 * Pembatalan oleh admin langsung dibuat 'approved' (customer tinggal melengkapi rekening).
 */
class RefundRequest extends Model
{
    use LogsActivity;

    public const OPEN = ['requested', 'approved', 'transferring'];

    public const REASONS = [
        'login_failed' => 'Tidak bisa login',
        'not_as_described' => 'Isi akun tidak sesuai deskripsi',
        'hackback' => 'Akun ditarik pemilik lama',
    ];

    public const STATUS_LABELS = [
        'requested' => 'Diajukan',
        'approved' => 'Disetujui — menunggu transfer',
        'transferring' => 'Sedang ditransfer',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai — dana dikirim',
    ];

    protected $fillable = [
        'user_id', 'refundable_type', 'refundable_id', 'amount', 'initiated_by', 'status', 'reason',
        'bank_name', 'account_number', 'account_holder', 'bank_completed_at', 'reviewed_by', 'reviewed_at', 'admin_note',
        'reason_code', 'evidence_paths', 'store_fault', 'claimed_by', 'claimed_at', 'open_key',
        'transfer_reference', 'transfer_proof_path', 'completed_by', 'completed_at',
    ];

    protected $hidden = ['account_number'];

    protected $casts = [
        'evidence_paths' => 'array',
        'store_fault' => 'boolean',
        'claimed_at' => 'datetime',
        'amount' => 'integer',
        'account_number' => 'encrypted',
        'reviewed_at' => 'datetime',
        'bank_completed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $refund) {
            $refund->open_key = $refund->isOpen()
                ? $refund->refundable_type . ':' . $refund->refundable_id
                : null;
        });
    }

    public function reasonLabel(): ?string
    {
        return self::REASONS[$this->reason_code] ?? null;
    }

    public function claimer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    // Nomor rekening tidak dicatat di activity log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('refund')
            ->logOnly(['status', 'amount', 'transfer_reference', 'reviewed_by', 'completed_by', 'store_fault', 'claimed_by'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function refundable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function hasBankDetails(): bool
    {
        return filled($this->bank_name) && filled($this->account_number) && filled($this->account_holder);
    }

    /**
     * Batas waktu SLA sesuai aturan pesanan: 'requested' → ditinjau dalam refund_review_hours sejak diajukan;
     * 'approved' + rekening lengkap → ditransfer dalam refund_transfer_hours sejak keduanya terpenuhi.
     * null = tidak ada batas berjalan (selesai/ditolak, atau menunggu rekening dari pembeli).
     */
    public function deadline(): ?\Illuminate\Support\Carbon
    {
        if ($this->status === 'requested') {
            return $this->created_at->copy()->addHours(StoreSettings::orderRule($this->refundable, 'refund_review_hours'));
        }
        if ($this->status === 'approved' && $this->hasBankDetails()) {
            $start = collect([$this->reviewed_at, $this->bank_completed_at])->filter()->max() ?? $this->updated_at;

            return $start->copy()->addHours(StoreSettings::orderRule($this->refundable, 'refund_transfer_hours'));
        }

        return null;
    }

    public function isOverdue(): bool
    {
        return (bool) $this->deadline()?->isPast();
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function kindLabel(): string
    {
        return $this->refundable_type === JokiOrder::class ? 'Jasa Joki' : 'Pembelian Akun';
    }

    public function referenceNumber(): string
    {
        $item = $this->refundable;

        return $item instanceof JokiOrder ? $item->order_number : ($item?->transaction_id ?? '-');
    }

    // Tampilkan hanya 4 digit terakhir rekening di daftar
    public function maskedAccount(): string
    {
        $number = (string) $this->account_number;

        return $number === '' ? '-' : str_repeat('•', max(0, strlen($number) - 4)) . substr($number, -4);
    }
}
