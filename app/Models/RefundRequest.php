<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Pengajuan refund untuk order joki atau pembelian akun (keputusan owner: refund 100%).
 * Alur: requested → approved → completed, atau requested → rejected.
 * Pembatalan oleh admin langsung dibuat 'approved' (customer tinggal melengkapi rekening).
 */
class RefundRequest extends Model
{
    use LogsActivity;

    public const OPEN = ['requested', 'approved'];

    public const STATUS_LABELS = [
        'requested' => 'Diajukan',
        'approved' => 'Disetujui — menunggu transfer',
        'rejected' => 'Ditolak',
        'completed' => 'Selesai — dana dikirim',
    ];

    protected $fillable = [
        'user_id', 'refundable_type', 'refundable_id', 'amount', 'initiated_by', 'status', 'reason',
        'bank_name', 'account_number', 'account_holder', 'reviewed_by', 'reviewed_at', 'admin_note',
        'transfer_reference', 'transfer_proof_path', 'completed_by', 'completed_at',
    ];

    protected $hidden = ['account_number'];

    protected $casts = [
        'amount' => 'integer',
        'account_number' => 'encrypted',
        'reviewed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Nomor rekening tidak dicatat di activity log
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('refund')
            ->logOnly(['status', 'amount', 'transfer_reference', 'reviewed_by', 'completed_by'])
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
