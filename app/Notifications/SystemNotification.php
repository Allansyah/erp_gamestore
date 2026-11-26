<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi umum: selalu tersimpan di database (lonceng notifikasi, langsung),
 * email hanya untuk kejadian penting ($mail = true) dan dikirim lewat antrean. Jangan memuat password/token/kredensial.
 */
class SystemNotification extends Notification implements ShouldQueue
{
    use Queueable;

    // Email lewat antrean (keputusan owner 2026-11-27): dicoba ulang 3x dengan jeda; gagal permanen → failed_jobs
    public int $tries = 3;

    public array $backoff = [60, 300];

    // Diisi Notify: kanal yang dipakai untuk pengiriman ini (database langsung, mail via antrean)
    public ?array $onlyChannels = null;

    public function __construct(
        public string $kind,
        public string $title,
        public string $message,
        public ?string $url = null,
        public bool $mail = false,
        // Kunci penggabungan: bila penerima masih punya notifikasi belum dibaca dengan ref sama, tidak dikirim lagi (NOT-01)
        public ?string $ref = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return $this->onlyChannels ?? ($this->mail ? ['database', 'mail'] : ['database']);
    }

    public function toArray(object $notifiable): array
    {
        return ['kind' => $this->kind, 'title' => $this->title, 'message' => $this->message, 'url' => $this->url, 'ref' => $this->ref];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->title)->greeting('Halo ' . $notifiable->name . ',')->line($this->message);

        return $this->url ? $mail->action('Lihat detail', $this->url) : $mail;
    }
}
