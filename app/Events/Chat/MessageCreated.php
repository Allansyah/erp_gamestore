<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Pesan baru di satu percakapan → semua peserta yang sedang membuka chat. */
class MessageCreated implements ShouldBroadcastNow
{
    /** @param array $message data pesan tanpa field khusus penonton (klien menghitung "mine" dari sender_id) */
    public function __construct(public int $conversationId, public array $message) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.' . $this->conversationId)];
    }

    public function broadcastAs(): string
    {
        return 'message.created';
    }

    public function broadcastWith(): array
    {
        return ['message' => $this->message];
    }
}
