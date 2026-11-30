<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Channels\BroadcastChannel;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Log;
use Throwable;

class BroadcastStoredNotification
{
    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || ! ($event->notification instanceof SystemNotification)
            || ! ($event->notifiable instanceof User)) {
            return;
        }

        $broadcast = static function () use ($event): void {
            try {
                app(BroadcastChannel::class)->send($event->notifiable, $event->notification);
            } catch (Throwable $e) {
                Log::warning('Gagal menyiarkan notifikasi', [
                    'user_id' => $event->notifiable->getKey(),
                    'notification_id' => $event->notification->id,
                    'exception_type' => $e::class,
                ]);
            }
        };

        $connection = $event->response->getConnection();
        if ($connection->transactionLevel() > 0) {
            $connection->afterCommit($broadcast);
        } else {
            $broadcast();
        }
    }
}
