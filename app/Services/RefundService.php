<?php

namespace App\Services;

use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Alur refund (keputusan owner 2026-11-27: refund 100%, sama untuk joki & pembelian akun):
 *  1. Customer mengajukan (alasan + rekening)            → requested
 *  2. Admin menyetujui (order dibatalkan, dana ditahan)  → approved   | atau menolak beralasan → rejected
 *  3. Admin transfer manual + bukti & no. referensi       → completed
 * Pembatalan langsung oleh admin membuat pengajuan 'approved' (customer melengkapi rekening).
 * Semua langkah dikunci (lockForUpdate), tercatat di activity log dan dinotifikasi.
 */
class RefundService
{
    // Status pengerjaan joki yang masih boleh diajukan pembatalan
    public const JOKI_REFUNDABLE_STATUSES = ['queued', 'assigned', 'in_progress', 'awaiting_confirmation', 'disputed'];

    public const TRANSACTION_REFUNDABLE_STATUSES = ['paid', 'exception'];

    // "2×24 jam" dari config store.refund_transfer_hours
    public static function slaText(): string
    {
        $hours = (int) config('store.refund_transfer_hours', 48);

        return $hours % 24 === 0 ? ($hours / 24) . '×24 jam' : $hours . ' jam';
    }

    public static function resolve(string $kind, int $id): Model
    {
        return match ($kind) {
            'joki' => JokiOrder::findOrFail($id),
            'akun' => Transaction::findOrFail($id),
            default => abort(404),
        };
    }

    public static function openFor(Model $item): ?RefundRequest
    {
        return RefundRequest::where('refundable_type', $item::class)->where('refundable_id', $item->getKey())
            ->whereIn('status', RefundRequest::OPEN)->latest('id')->first();
    }

    // null = boleh mengajukan; selain itu pesan alasan ditolak
    public static function eligibilityError(Model $item, User $user): ?string
    {
        if ((int) $item->user_id !== $user->id) {
            return 'Pesanan ini bukan milik Anda.';
        }
        if (self::openFor($item)) {
            return 'Pengajuan refund untuk pesanan ini sedang diproses.';
        }
        if ($item instanceof JokiOrder) {
            if ($item->payment_status !== 'paid') {
                return 'Refund hanya untuk pesanan yang sudah dibayar.';
            }
            if (! in_array($item->status, self::JOKI_REFUNDABLE_STATUSES, true)) {
                return 'Pesanan yang sudah selesai atau dibatalkan tidak bisa diajukan refund.';
            }

            return null;
        }

        if (! in_array($item->status, self::TRANSACTION_REFUNDABLE_STATUSES, true)) {
            return 'Refund hanya untuk transaksi yang sudah dibayar.';
        }

        // Keputusan owner: komplain pembelian akun maks. N hari sejak dibayar ('exception' = kesalahan toko, selalu boleh)
        $days = (int) config('store.account_complaint_days', 3);
        if ($item->status === 'paid' && $item->paid_at && $item->paid_at->lt(now()->subDays($days))) {
            return "Batas komplain/refund pembelian akun adalah {$days} hari sejak pembayaran. Hubungi admin lewat chat bila ada kendala.";
        }

        return null;
    }

    public static function paidAmount(Model $item): int
    {
        return (int) ($item->paid_amount ?? $item->amount);
    }

    public static function request(Model $item, User $customer, array $data): RefundRequest
    {
        $refund = DB::transaction(function () use ($item, $customer, $data) {
            $item = $item::whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            if ($error = self::eligibilityError($item, $customer)) {
                throw new DomainException($error);
            }

            $refund = RefundRequest::create([
                'user_id' => $customer->id, 'refundable_type' => $item::class, 'refundable_id' => $item->getKey(),
                'amount' => self::paidAmount($item), 'initiated_by' => 'customer', 'status' => 'requested',
                'reason' => $data['reason'], 'bank_name' => $data['bank_name'],
                'account_number' => $data['account_number'], 'account_holder' => $data['account_holder'],
                'bank_completed_at' => now(),
            ]);

            if ($item instanceof JokiOrder) {
                $item->events()->create(['user_id' => $customer->id, 'type' => 'refund', 'note' => 'Pembeli mengajukan pembatalan & refund: ' . $data['reason']]);
            }

            return $refund;
        });

        Notify::managers(new SystemNotification('refund_requested', 'Pengajuan refund baru',
            "{$customer->name} mengajukan refund {$refund->kindLabel()} {$refund->referenceNumber()} sebesar Rp " . number_format($refund->amount, 0, ',', '.') . '.',
            route('admin.refunds.show', $refund)));

        return $refund;
    }

    public static function approve(RefundRequest $refund, User $admin, ?string $note = null): RefundRequest
    {
        DB::transaction(function () use ($refund, $admin, $note) {
            $fresh = self::lockRequest($refund, ['requested']);
            $item = $fresh->refundable;

            if ($item instanceof JokiOrder) {
                $item->cancelByAdmin($admin, 'Pembatalan & refund disetujui admin' . ($note ? ': ' . $note : '.'));
            } else {
                self::markTransactionRefundPending($item, $fresh->amount, $fresh->reason ?? $note ?? 'Refund disetujui');
            }

            $fresh->update(['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $note]);
        });

        $refund->refresh();
        Notify::user($refund->user, new SystemNotification('refund_approved', 'Refund disetujui',
            "Pengajuan refund {$refund->referenceNumber()} disetujui. Dana Rp " . number_format($refund->amount, 0, ',', '.') . ' akan ditransfer ke rekening Anda'
            . ($refund->hasBankDetails() ? ' maksimal ' . self::slaText() . '.' : ' — mohon lengkapi data rekening; dana ditransfer maksimal ' . self::slaText() . ' setelah rekening lengkap.'),
            route('refunds.index'), true));

        return $refund;
    }

    public static function reject(RefundRequest $refund, User $admin, string $reason): RefundRequest
    {
        DB::transaction(function () use ($refund, $admin, $reason) {
            $fresh = self::lockRequest($refund, ['requested']);
            $fresh->update(['status' => 'rejected', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $reason]);

            if ($fresh->refundable instanceof JokiOrder) {
                $fresh->refundable->events()->create(['user_id' => $admin->id, 'type' => 'refund', 'note' => 'Pengajuan refund ditolak: ' . $reason]);
            }
        });

        $refund->refresh();
        Notify::user($refund->user, new SystemNotification('refund_rejected', 'Pengajuan refund ditolak',
            "Pengajuan refund {$refund->referenceNumber()} ditolak. Alasan: {$reason}", route('refunds.index'), true));

        return $refund;
    }

    // Pembatalan/refund yang dimulai admin → langsung disetujui; customer melengkapi rekening
    public static function adminInitiated(Model $item, User $admin, string $reason, ?int $amount = null): RefundRequest
    {
        $refund = DB::transaction(function () use ($item, $admin, $reason, $amount) {
            $open = self::openFor($item);
            $attributes = ['status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $reason];

            if ($open) {
                $open->update($attributes + ($amount ? ['amount' => $amount] : []));

                return $open;
            }

            return RefundRequest::create($attributes + [
                'user_id' => $item->user_id, 'refundable_type' => $item::class, 'refundable_id' => $item->getKey(),
                'amount' => $amount ?? self::paidAmount($item), 'initiated_by' => 'admin',
            ]);
        });

        $refund->refresh();
        Notify::user($refund->user, new SystemNotification('refund_approved', 'Pesanan dibatalkan — refund diproses',
            "Pesanan {$refund->referenceNumber()} dibatalkan admin ({$reason}). Dana Rp " . number_format($refund->amount, 0, ',', '.') . ' akan dikembalikan maksimal '
            . self::slaText() . ($refund->hasBankDetails() ? '.' : ' setelah Anda melengkapi data rekening.'),
            route('refunds.index'), true));

        return $refund;
    }

    public static function updateBank(RefundRequest $refund, array $bank, User $actor): RefundRequest
    {
        DB::transaction(function () use ($refund, $bank) {
            self::lockRequest($refund, RefundRequest::OPEN)->update([
                'bank_name' => $bank['bank_name'], 'account_number' => $bank['account_number'], 'account_holder' => $bank['account_holder'],
                'bank_completed_at' => now(),
            ]);
        });

        activity('refund')->performedOn($refund)->causedBy($actor)->log('data rekening refund diperbarui');

        if ($actor->id === $refund->user_id) {
            Notify::managers(new SystemNotification('refund_bank', 'Data rekening refund dilengkapi',
                "{$actor->name} melengkapi rekening untuk refund {$refund->referenceNumber()}.", route('admin.refunds.show', $refund)));
        }

        return $refund->refresh();
    }

    public static function complete(RefundRequest $refund, User $admin, string $reference, ?string $proofPath): RefundRequest
    {
        DB::transaction(function () use ($refund, $admin, $reference, $proofPath) {
            $fresh = self::lockRequest($refund, ['approved']);
            if (! $fresh->hasBankDetails()) {
                throw new DomainException('Data rekening tujuan belum lengkap.');
            }

            $item = $fresh->refundable;
            if ($item instanceof JokiOrder) {
                $item->confirmRefund($admin, $fresh->amount, $reference);
            } else {
                self::markTransactionRefunded($item, $admin, $reference);
            }

            $fresh->update([
                'status' => 'completed', 'transfer_reference' => $reference, 'transfer_proof_path' => $proofPath,
                'completed_by' => $admin->id, 'completed_at' => now(),
            ]);
        });

        $refund->refresh();
        Notify::user($refund->user, new SystemNotification('refund_completed', 'Refund selesai',
            "Refund Rp " . number_format($refund->amount, 0, ',', '.') . " untuk {$refund->referenceNumber()} sudah ditransfer ke {$refund->bank_name} a.n. {$refund->account_holder} (ref: {$reference}).",
            route('refunds.index'), true));

        return $refund;
    }

    // Dipakai jalur lama Finance (konfirmasi/batal refund transaksi) agar pengajuan ikut tertutup
    public static function closeOpenFor(Model $item, User $admin, string $status, ?string $reference = null, ?string $note = null): void
    {
        $open = self::openFor($item);
        $open?->update(array_filter([
            'status' => $status, 'transfer_reference' => $reference, 'admin_note' => $note,
            'completed_by' => $status === 'completed' ? $admin->id : null,
            'completed_at' => $status === 'completed' ? now() : null,
            'reviewed_by' => $open->reviewed_by ?? $admin->id, 'reviewed_at' => $open->reviewed_at ?? now(),
        ], fn ($v) => $v !== null));
    }

    private static function lockRequest(RefundRequest $refund, array $allowed): RefundRequest
    {
        $fresh = RefundRequest::whereKey($refund->id)->lockForUpdate()->firstOrFail();
        if (! in_array($fresh->status, $allowed, true)) {
            throw new DomainException('Pengajuan refund sudah berstatus ' . $fresh->statusLabel() . '.');
        }

        return $fresh;
    }

    private static function markTransactionRefundPending(Transaction $tx, int $amount, string $reason): void
    {
        $tx = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
        if (! in_array($tx->status, self::TRANSACTION_REFUNDABLE_STATUSES, true)) {
            throw new DomainException("Transaksi berstatus {$tx->status} tidak bisa direfund.");
        }

        $tx->update([
            'status_before_refund' => $tx->status, 'status' => 'refund_pending', 'refund_amount' => $amount,
            'refund_reason' => $reason, 'refund_requested_at' => now(),
        ]);
    }

    private static function markTransactionRefunded(Transaction $tx, User $admin, string $reference): void
    {
        $tx = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
        if ($tx->status !== 'refund_pending') {
            throw new DomainException('Transaksi tidak sedang menunggu refund.');
        }

        $tx->update(['status' => 'refunded', 'refund_reference' => $reference, 'refunded_at' => now(), 'refunded_by' => $admin->id]);
    }
}
