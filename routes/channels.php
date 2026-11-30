<?php

use App\Models\Conversation;
use App\Notifications\BroadcastStoredNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;

// Siarkan hanya setelah kanal database berhasil menyimpan notifikasi.
Event::listen(NotificationSent::class, BroadcastStoredNotification::class);

// Kanal pribadi per user (badge chat, notifikasi realtime)
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->getKey() === (string) $id;
});

// Kanal percakapan: aturan sama dengan HTTP chat (pembeli pemilik, pengelola chat, penjoki yang SEDANG ditugaskan & tidak di-ban)
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    $conversation = Conversation::find((int) $conversationId);

    return $conversation !== null && $conversation->isParticipant($user);
});
