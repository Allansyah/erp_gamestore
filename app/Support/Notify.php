<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman notifikasi yang tidak boleh menggagalkan proses utama (PRD: kegagalan email tidak membatalkan transaksi).
 * Notifikasi database dicoba lebih dulu; email terpisah sehingga gagal SMTP tidak menghilangkan lonceng.
 */
class Notify
{
    public static function user(?User $user, SystemNotification $notification): void
    {
        if (! $user) {
            return;
        }

        try {
            $user->notifyNow($notification, ['database']);
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan notifikasi', ['user_id' => $user->id, 'kind' => $notification->kind, 'error' => $e->getMessage()]);
        }

        if ($notification->mail) {
            try {
                $user->notifyNow($notification, ['mail']);
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email notifikasi', ['user_id' => $user->id, 'kind' => $notification->kind, 'error' => $e->getMessage()]);
            }
        }
    }

    // Superuser & Administrator aktif (keputusan owner: notifikasi pelanggaran/refund ke dua role ini)
    public static function managers(SystemNotification $notification, ?User $except = null): void
    {
        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Superuser', 'Administrator']))->where('status', 'active')
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->get()
            ->each(fn (User $user) => self::user($user, $notification));
    }
}
