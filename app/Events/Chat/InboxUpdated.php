<?php

namespace App\Events\Chat;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Ke kanal pribadi satu user: angka belum dibaca per percakapan & total (badge navbar, daftar chat, inbox). */
class InboxUpdated implements ShouldBroadcastNow
{
    public function __construct(public int $userId, public array $payload) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.' . $this->userId)];
    }

    public function broadcastAs(): string
    {
        return 'chat.inbox';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
