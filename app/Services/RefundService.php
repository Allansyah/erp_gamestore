<?php

namespace App\Services;

use App\Models\AkunGame;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use App\Support\StoreSettings;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RefundService
{
    // Status pengerjaan joki yang masih boleh diajukan pembatalan
    public const JOKI_REFUNDABLE_STATUSES = ['queued', 'assigned', 'in_progress', 'awaiting_confirmation', 'disputed'];

    public const TRANSACTION_REFUNDABLE_STATUSES = ['paid', 'exception'];

    private const EXCEPTION_NOTE = 'Otomatis: pembayaran masuk setelah akun terjual';

    // Teks kebijakan umum atau SLA yang disepakati untuk pesanan tertentu.
    public static function slaText(Transaction|JokiOrder|null $order = null): string
    {
        $hours = StoreSettings::orderRule($order, 'refund_transfer_hours');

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

    public static function openFor(Model $item, bool $lock = false): ?RefundRequest
    {
        return RefundRequest::where('open_key', $item::class . ':' . $item->getKey())
            ->when($lock, fn ($query) => $query->lockForUpdate())->first();
    }

    // null = boleh mengajukan; selain itu pesan alasan ditolak
    public static function eligibilityError(Model $item, User $user, bool $lock = false): ?string
    {
        if ((int) $item->user_id !== $user->id) {
            return 'Pesanan ini bukan milik Anda.';
        }
        if (self::openFor($item, $lock)) {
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

        if ($item->status === 'exception') {
            return 'Refund pembayaran ini diproses otomatis.';
        }
        if ($item->status !== 'paid') {
            return 'Refund hanya untuk transaksi yang sudah dibayar.';
        }

        // Komplain pembelian akun dibatasi sejak pembayaran.
        $days = StoreSettings::orderRule($item, 'account_complaint_days');
        if ($item->paid_at && $item->paid_at->lt(now()->subDays($days))) {
            return "Batas komplain/refund pembelian akun adalah {$days} hari sejak pembayaran. Hubungi admin lewat chat bila ada kendala.";
        }

        return null;
    }

    public static function paidAmount(Model $item): int
    {
        return (int) ($item->paid_amount ?? $item->amount);
    }

    public static function refundPercent(Model $item, bool $storeFault = false): int
    {
        if (! $item instanceof JokiOrder) {
            return 100;
        }

        return match ($item->status) {
            'queued', 'assigned' => 100,
            'in_progress', 'awaiting_confirmation', 'disputed' => $storeFault
                ? 100
                : max(0, min(100, StoreSettings::orderRule($item, 'joki_refund_started_percent'))),
            default => 0,
        };
    }

    public static function refundAmount(Model $item, bool $storeFault = false): int
    {
        return intdiv(self::paidAmount($item) * self::refundPercent($item, $storeFault), 100);
    }

    public static function request(Model $item, User $customer, array $data): RefundRequest
    {
        $paths = [];
        try {
            return DB::transaction(function () use ($item, $customer, $data, &$paths) {
                $item = $item::whereKey($item->getKey())->lockForUpdate()->firstOrFail();
                if ($error = self::eligibilityError($item, $customer, lock: true)) {
                    throw new DomainException($error);
                }

                $refund = RefundRequest::create([
                    'user_id' => $customer->id, 'refundable_type' => $item::class, 'refundable_id' => $item->getKey(),
                    'amount' => self::refundAmount($item), 'initiated_by' => 'customer', 'status' => 'requested',
                    'reason' => $data['reason'], 'reason_code' => $data['reason_code'] ?? null,
                    'bank_name' => $data['bank_name'], 'account_number' => $data['account_number'],
                    'account_holder' => $data['account_holder'], 'bank_completed_at' => now(),
                ]);

                foreach ($data['evidence'] ?? [] as $file) {
                    $path = $file->store('refund-evidence/' . $refund->id, 'local');
                    if ($path === false) {
                        throw new RuntimeException('Bukti pembeli gagal disimpan.');
                    }
                    $paths[] = $path;
                }
                if ($paths) {
                    $refund->update(['evidence_paths' => $paths]);
                }

                if ($item instanceof JokiOrder) {
                    $item->events()->create(['user_id' => $customer->id, 'type' => 'refund', 'note' => 'Pembeli mengajukan pembatalan & refund: ' . $data['reason']]);
                }

                self::afterCommit(fn () => Notify::managers(new SystemNotification('refund_requested', 'Pengajuan refund baru',
                    "{$customer->name} mengajukan refund {$refund->kindLabel()} {$refund->referenceNumber()} sebesar Rp " . number_format($refund->amount, 0, ',', '.') . '.',
                    route('admin.refunds.show', $refund))));

                return $refund;
            });
        } catch (Throwable $e) {
            if ($paths) {
                Storage::disk('local')->delete($paths);
            }
            throw $e;
        }
    }

    public static function approve(RefundRequest $refund, User $admin, ?string $note = null, bool $storeFault = false): RefundRequest
    {
        return DB::transaction(function () use ($refund, $admin, $note, $storeFault) {
            $fresh = self::lockRequest($refund, ['requested']);
            $item = $fresh->refundable;
            $amount = $storeFault ? self::refundAmount($item, true) : $fresh->amount;
            if ($amount < 1) {
                throw new DomainException('Nominal refund tidak valid.');
            }

            if ($item instanceof JokiOrder) {
                self::markJokiRefundPending($item, $admin, 'Pembatalan & refund disetujui admin' . ($note ? ': ' . $note : '.'));
            } else {
                self::markTransactionRefundPending($item, $amount, $fresh->reason ?? $note ?? 'Refund disetujui');
            }

            $fresh->update([
                'status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                'admin_note' => $note, 'store_fault' => $storeFault, 'amount' => $amount,
            ]);

            self::notifyApproved($fresh);

            return $fresh;
        });
    }

    public static function reject(RefundRequest $refund, User $admin, string $reason): RefundRequest
    {
        return DB::transaction(function () use ($refund, $admin, $reason) {
            $fresh = self::lockRequest($refund, ['requested']);
            $fresh->update(['status' => 'rejected', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $reason]);

            if ($fresh->refundable instanceof JokiOrder) {
                $fresh->refundable->events()->create(['user_id' => $admin->id, 'type' => 'refund', 'note' => 'Pengajuan refund ditolak: ' . $reason]);
            }

            self::afterCommit(fn () => Notify::user($fresh->user, new SystemNotification('refund_rejected', 'Pengajuan refund ditolak',
                "Pengajuan refund {$fresh->referenceNumber()} ditolak. Alasan: {$reason}", route('refunds.index'), true)));

            return $fresh;
        });
    }

    public static function adminInitiated(Model $item, User $admin, string $reason): RefundRequest
    {
        return DB::transaction(function () use ($item, $admin, $reason) {
            $item = $item::whereKey($item->getKey())->lockForUpdate()->firstOrFail();
            $open = self::openFor($item, lock: true);
            $alreadyPending = $item instanceof JokiOrder
                ? $item->status === 'cancelled' && $item->payment_status === 'refund_pending'
                : $item->status === 'refund_pending';

            if ($alreadyPending && $open && $open->status !== 'requested') {
                return $open;
            }

            $amount = self::refundAmount($item, true);
            if ($item instanceof JokiOrder) {
                // Order lama bisa sudah dibatalkan sebelum pengajuan refund dibuat.
                if ($alreadyPending) {
                    $amount = self::paidAmount($item);
                }
                self::markJokiRefundPending($item, $admin, $reason);
            } else {
                self::markTransactionRefundPending($item, $amount, $reason);
            }

            $attributes = [
                'status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'admin_note' => $reason,
                'amount' => $amount, 'store_fault' => true, 'initiated_by' => 'admin',
            ];

            $refund = $open ?? new RefundRequest([
                'user_id' => $item->user_id, 'refundable_type' => $item::class, 'refundable_id' => $item->getKey(),
            ]);
            $refund->fill($attributes)->save();
            self::notifyApproved($refund);

            return $refund;
        });
    }

    public static function autoApproveException(Transaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $tx = Transaction::whereKey($tx->id)->lockForUpdate()->firstOrFail();
            if ($tx->status !== 'exception' || self::openFor($tx, lock: true)) {
                return;
            }

            $amount = self::refundAmount($tx, true);
            self::markTransactionRefundPending($tx, $amount, self::EXCEPTION_NOTE);
            $refund = RefundRequest::create([
                'user_id' => $tx->user_id, 'refundable_type' => $tx::class, 'refundable_id' => $tx->id,
                'status' => 'approved', 'initiated_by' => 'admin', 'reviewed_at' => now(), 'amount' => $amount,
                'store_fault' => true, 'admin_note' => self::EXCEPTION_NOTE,
            ]);

            self::notifyApproved($refund);
            self::afterCommit(fn () => Notify::managers(new SystemNotification('payment_exception', 'Refund pembayaran terlambat',
                "Pembayaran {$refund->referenceNumber()} masuk setelah akun terjual. Refund disetujui otomatis.",
                route('admin.refunds.show', $refund))));
        });
    }

    private static function notifyApproved(RefundRequest $refund): void
    {
        self::afterCommit(fn () => Notify::user($refund->user, new SystemNotification('refund_approved', 'Refund disetujui',
            "Pengajuan refund {$refund->referenceNumber()} disetujui. Dana Rp " . number_format($refund->amount, 0, ',', '.') . ' akan ditransfer ke rekening Anda'
            . ($refund->hasBankDetails() ? ' maksimal ' . self::slaText($refund->refundable) . '.' : ' — mohon lengkapi data rekening; dana ditransfer maksimal ' . self::slaText($refund->refundable) . ' setelah rekening lengkap.'),
            route('refunds.index'), true)));
    }

    public static function updateBank(RefundRequest $refund, array $bank, User $actor): RefundRequest
    {
        return DB::transaction(function () use ($refund, $bank, $actor) {
            $fresh = self::lockRequest($refund, ['requested', 'approved']);
            if ($fresh->claimed_by !== null) {
                throw new DomainException('Rekening tidak dapat diubah saat tugas transfer sedang diambil.');
            }

            $fresh->update($bank + ['bank_completed_at' => $fresh->bank_completed_at ?? now()]);
            activity('refund')->performedOn($fresh)->causedBy($actor)->log('data rekening refund diperbarui');

            if ($actor->id === $fresh->user_id) {
                self::afterCommit(fn () => Notify::managers(new SystemNotification('refund_bank', 'Data rekening refund dilengkapi',
                    "{$actor->name} melengkapi rekening untuk refund {$fresh->referenceNumber()}.", route('admin.refunds.show', $fresh))));
            }

            return $fresh;
        });
    }

    public static function claim(RefundRequest $refund, User $admin): void
    {
        DB::transaction(function () use ($refund, $admin) {
            $fresh = self::lockRequest($refund, ['approved']);
            if (! $fresh->hasBankDetails()) {
                throw new DomainException('Data rekening tujuan belum lengkap.');
            }
            if ($fresh->claimed_by === $admin->id) {
                return;
            }
            if ($fresh->claimed_by !== null) {
                throw new DomainException('Tugas transfer sudah diambil admin lain.');
            }

            $fresh->update(['claimed_by' => $admin->id, 'claimed_at' => now()]);
        });
    }

    public static function release(RefundRequest $refund, User $admin): void
    {
        DB::transaction(function () use ($refund, $admin) {
            $fresh = self::lockRequest($refund, ['approved']);
            self::requireClaimer($fresh, $admin);
            $fresh->update(['claimed_by' => null, 'claimed_at' => null]);
        });
    }

    private static function requireClaimer(RefundRequest $refund, User $admin): void
    {
        if ($refund->claimed_by === null) {
            throw new DomainException('Ambil tugas transfer dulu');
        }
        if ($refund->claimed_by !== $admin->id) {
            throw new DomainException('Tugas transfer sudah diambil admin lain.');
        }
    }

    public static function complete(RefundRequest $refund, User $admin, string $reference, ?string $proofPath): RefundRequest
    {
        return DB::transaction(function () use ($refund, $admin, $reference, $proofPath) {
            $fresh = self::lockRequest($refund, ['approved']);
            self::requireClaimer($fresh, $admin);
            if (! $fresh->hasBankDetails()) {
                throw new DomainException('Data rekening tujuan belum lengkap.');
            }

            $item = $fresh->refundable;
            $completedAt = now();
            if ($item instanceof JokiOrder) {
                $item->confirmRefund($admin, $fresh->amount, $reference);
            } else {
                self::markTransactionRefunded($item, $admin, $reference, $completedAt);
            }

            $fresh->update([
                'status' => 'completed', 'transfer_reference' => $reference, 'transfer_proof_path' => $proofPath,
                'completed_by' => $admin->id, 'completed_at' => $completedAt,
            ]);

            self::afterCommit(fn () => Notify::user($fresh->user, new SystemNotification('refund_completed', 'Refund selesai',
                "Refund Rp " . number_format($fresh->amount, 0, ',', '.') . " untuk {$fresh->referenceNumber()} sudah ditransfer ke {$fresh->bank_name} a.n. {$fresh->account_holder} (ref: {$reference}).",
                route('refunds.index'), true)));

            return $fresh;
        });
    }

    public static function secure(RefundRequest $refund, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($refund, $admin, $note) {
            $fresh = self::lockRequest($refund, ['completed']);
            $tx = $fresh->refundable;
            if (! $tx instanceof Transaction || $tx->status_before_refund !== 'paid') {
                throw new DomainException('Refund ini tidak terkait karantina akun.');
            }

            $account = AkunGame::withTrashed()->whereKey($tx->akun_game_id)->lockForUpdate()->firstOrFail();
            $latestRefund = Transaction::where('akun_game_id', $account->id)->where('status', 'refunded')
                ->where('status_before_refund', 'paid')->latest('refunded_at')->latest('id')->value('id');
            if ($account->trashed() || ! $account->quarantined_at?->equalTo($fresh->completed_at) || $latestRefund !== $tx->id) {
                throw new DomainException('Akun tidak sedang dikarantina untuk refund ini.');
            }

            $account->update(['secured_at' => now(), 'secured_by' => $admin->id, 'quarantined_at' => null, 'status' => 'ready', 'sold_at' => null]);
            activity('refund')->performedOn($fresh)->causedBy($admin)->withProperties(['note' => $note])->log('akun diamankan dan dikembalikan ke katalog');
        });
    }

    private static function afterCommit(callable $notify): void
    {
        DB::afterCommit(function () use ($notify) {
            try {
                $notify();
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    private static function lockRequest(RefundRequest $refund, array $allowed): RefundRequest
    {
        $item = $refund->refundable()->lockForUpdate()->firstOrFail();
        $fresh = RefundRequest::whereKey($refund->id)->lockForUpdate()->firstOrFail();
        if (! in_array($fresh->status, $allowed, true)) {
            throw new DomainException('Pengajuan refund sudah berstatus ' . $fresh->statusLabel() . '.');
        }

        return $fresh->setRelation('refundable', $item);
    }

    private static function markJokiRefundPending(JokiOrder $order, User $admin, string $reason): void
    {
        if ($order->status === 'cancelled' && $order->payment_status === 'refund_pending') {
            return;
        }
        if ($order->payment_status !== 'paid' || ! in_array($order->status, self::JOKI_REFUNDABLE_STATUSES, true)) {
            throw new DomainException('Pesanan joki ini tidak bisa direfund.');
        }

        $order->cancelByAdmin($admin, $reason);
    }

    private static function markTransactionRefundPending(Transaction $tx, int $amount, string $reason): void
    {
        if ($tx->status === 'refund_pending') {
            $tx->update(['refund_amount' => $amount, 'refund_reason' => $reason]);

            return;
        }
        if (! in_array($tx->status, self::TRANSACTION_REFUNDABLE_STATUSES, true)) {
            throw new DomainException("Transaksi berstatus {$tx->status} tidak bisa direfund.");
        }

        $tx->update([
            'status_before_refund' => $tx->status, 'status' => 'refund_pending', 'refund_amount' => $amount,
            'refund_reason' => $reason, 'refund_requested_at' => now(),
        ]);
    }

    private static function markTransactionRefunded(Transaction $tx, User $admin, string $reference, \Illuminate\Support\Carbon $completedAt): void
    {
        if ($tx->status !== 'refund_pending') {
            throw new DomainException('Transaksi tidak sedang menunggu refund.');
        }

        $tx->update(['status' => 'refunded', 'refund_reference' => $reference, 'refunded_at' => $completedAt, 'refunded_by' => $admin->id]);

        if ($tx->status_before_refund === 'paid') {
            AkunGame::withTrashed()->whereKey($tx->akun_game_id)->lockForUpdate()->firstOrFail()->update([
                'status' => 'sold', 'quarantined_at' => $completedAt, 'secured_at' => null, 'secured_by' => null,
            ]);
        }
    }
}
