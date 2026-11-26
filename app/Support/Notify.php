<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Log;

/**
 * Pengiriman notifikasi yang tidak boleh menggagalkan proses utama (PRD: kegagalan email tidak membatalkan transaksi).
 * Notifikasi database disimpan langsung; email lewat antrean sehingga gagal SMTP tidak menghilangkan lonceng dan dicoba ulang.
 */
class Notify
{
    public static function user(?User $user, SystemNotification $notification): void
    {
        if (! $user || ($notification->ref && self::hasUnread($user, $notification->ref))) {
            return;
        }

        try {
            $user->notifyNow($notification, ['database']);
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan notifikasi', ['user_id' => $user->id, 'kind' => $notification->kind, 'error' => $e->getMessage()]);
        }

        if ($notification->mail) {
            try {
                // Masuk antrean (jobs): proses utama tidak menunggu SMTP; gagal dicoba ulang lalu tercatat di failed_jobs
                $mail = clone $notification;
                $mail->onlyChannels = ['mail'];
                $user->notify($mail);
            } catch (\Throwable $e) {
                Log::error('Gagal memasukkan email notifikasi ke antrean', ['user_id' => $user->id, 'kind' => $notification->kind, 'error' => $e->getMessage()]);
            }
        }
    }

    public static function hasUnread(User $user, string $ref): bool
    {
        return $user->unreadNotifications()->where('data', 'like', '%"ref":' . json_encode($ref) . '%')->exists();
    }

    // Dipanggil saat user membuka sumbernya (mis. percakapan) → notifikasi terkait ikut dibaca
    public static function markRefRead(User $user, string $ref): void
    {
        $user->unreadNotifications()->where('data', 'like', '%"ref":' . json_encode($ref) . '%')->update(['read_at' => now()]);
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
