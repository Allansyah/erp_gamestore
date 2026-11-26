<?php

namespace App\Services;

use App\Models\JokiOrder;
use App\Models\JokiOrderEvent;
use App\Models\Transaction;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Support\Facades\Log;

/**
 * NOT-01: notifikasi status pesanan ke penerima yang sah saja.
 * Email (keputusan owner) hanya untuk kejadian penting: pembayaran diterima & bukti selesai joki.
 * Dipanggil setelah commit; kegagalan tidak membatalkan perubahan status.
 */
class OrderNotifier
{
    public static function jokiEvent(JokiOrder $order, ?JokiOrderEvent $event): void
    {
        if (! $event) {
            return;
        }

        try {
            self::dispatchJoki($order, $event);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi order joki', ['order_id' => $order->id, 'error' => $e->getMessage()]);
        }
    }

    public static function transactionPaid(Transaction $tx, string $outcome): void
    {
        try {
            $url = route('payment.success', $tx->id);
            if ($outcome === 'paid') {
                Notify::user($tx->user, new SystemNotification('payment', 'Pembayaran diterima',
                    "Pembayaran {$tx->transaction_id} berhasil. Detail akun bisa dilihat di halaman pesanan.", $url, true));
            } elseif ($outcome === 'exception') {
                Notify::user($tx->user, new SystemNotification('payment', 'Pembayaran diterima — perlu ditinjau admin',
                    "Pembayaran {$tx->transaction_id} masuk setelah akun tidak tersedia. Admin akan menghubungi Anda untuk penggantian atau refund.", route('payment.history'), true));
                Notify::managers(new SystemNotification('payment_exception', 'Pembayaran perlu ditinjau',
                    "Transaksi {$tx->transaction_id} dibayar tetapi akun sudah tidak tersedia (exception).", route('finance.index')));
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi pembayaran akun', ['transaction_id' => $tx->id, 'error' => $e->getMessage()]);
        }
    }

    private static function dispatchJoki(JokiOrder $order, JokiOrderEvent $event): void
    {
        $order->loadMissing(['user', 'assignee']);
        $number = $order->order_number;
        $customerUrl = route('joki-orders.show', $order);
        $adminUrl = route('admin.joki-orders.show', $order);
        $customer = fn (string $title, string $message, bool $mail = false) => Notify::user($order->user, new SystemNotification('joki_order', $title, $message, $customerUrl, $mail));
        $worker = fn (string $title, string $message) => Notify::user($order->assignee, new SystemNotification('joki_order', $title, $message, $adminUrl));
        $managers = fn (string $title, string $message) => Notify::managers(new SystemNotification('joki_order', $title, $message, $adminUrl));

        match (true) {
            $event->type === 'payment' && $event->to_status === 'queued' => [
                $customer('Pembayaran joki diterima', "Pembayaran {$number} berhasil. Pesanan masuk antrean dan segera ditugaskan ke penjoki.", true),
                $managers('Order joki baru', "{$number} sudah dibayar dan menunggu penugasan penjoki."),
            ],
            $event->type === 'assign' => [
                $worker('Order baru ditugaskan', "Anda ditugaskan mengerjakan {$number}."),
                $customer('Penjoki ditugaskan', "Pesanan {$number} sudah ditugaskan ke penjoki."),
            ],
            $event->type === 'status' && $event->from_status === 'assigned' && $event->to_status === 'in_progress' =>
                $customer('Pesanan mulai dikerjakan', "Pesanan {$number} sedang dikerjakan."),
            $event->to_status === 'awaiting_confirmation' =>
                $customer('Bukti selesai dikirim', "Penjoki mengirim bukti selesai untuk {$number}. Mohon periksa lalu konfirmasi atau ajukan komplain dalam " . JokiOrder::AUTO_COMPLETE_DAYS . ' hari.', true),
            $event->to_status === 'disputed' => [
                $managers('Komplain pembeli', "Pembeli mengajukan komplain untuk {$number}."),
                $worker('Komplain pembeli', "Pembeli mengajukan komplain untuk {$number}. Tunggu arahan admin."),
            ],
            $event->type === 'rework' => $worker('Perlu dikerjakan ulang', "Admin meminta {$number} dikerjakan ulang."),
            $event->to_status === 'completed' => [
                $customer('Pesanan selesai', "Pesanan {$number} selesai. Bagikan pengalaman Anda lewat ulasan."),
                $worker('Order selesai', "{$number} ditandai selesai."),
            ],
            $event->type === 'release' => $managers('Order dilepas penjoki', "{$number} dilepas penjoki dan perlu ditugaskan ulang."),
            default => null,
        };
    }
}
