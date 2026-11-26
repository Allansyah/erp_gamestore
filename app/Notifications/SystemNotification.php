<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi umum: selalu tersimpan di database (lonceng notifikasi),
 * email hanya untuk kejadian penting ($mail = true). Jangan memuat password/token/kredensial.
 */
class SystemNotification extends Notification
{
    use Queueable;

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
        return $this->mail ? ['database', 'mail'] : ['database'];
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
