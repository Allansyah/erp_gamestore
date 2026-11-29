<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Centang: peserta $userId sudah menerima (delivered) / membaca (read) sampai pesan $messageId. */
class ReceiptUpdated implements ShouldBroadcastNow
{
    public function __construct(public int $conversationId, public int $userId, public string $type, public int $messageId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.' . $this->conversationId)];
    }

    public function broadcastAs(): string
    {
        return 'receipt.updated';
    }

    public function broadcastWith(): array
    {
        return ['user_id' => $this->userId, 'type' => $this->type, 'message_id' => $this->messageId];
    }
}
