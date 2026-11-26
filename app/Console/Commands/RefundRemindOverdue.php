<?php

namespace App\Console\Commands;

use App\Models\RefundRequest;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Console\Command;

// SLA refund: ingatkan Superuser/Administrator atas refund yang lewat batas (satu notifikasi belum-dibaca per refund)
class RefundRemindOverdue extends Command
{
    protected $signature = 'refunds:remind-overdue';

    protected $description = 'Kirim notifikasi ke pengelola untuk pengajuan refund yang melewati batas SLA';

    public function handle(): int
    {
        $overdue = RefundRequest::whereIn('status', RefundRequest::OPEN)->get()->filter->isOverdue();

        foreach ($overdue as $refund) {
            Notify::managers(new SystemNotification('refund_overdue', 'Refund lewat batas waktu',
                "Refund {$refund->referenceNumber()} ({$refund->statusLabel()}) melewati batas {$refund->deadline()->format('d M Y H:i')}.",
                route('admin.refunds.show', $refund), false, 'refund-overdue:' . $refund->id));
        }

        $this->info($overdue->count() . ' refund lewat batas.');

        return self::SUCCESS;
    }
}
