<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

// Kanal pribadi per user (badge chat, notifikasi realtime)
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Kanal percakapan: aturan sama dengan HTTP chat (pembeli pemilik, pengelola chat, penjoki yang SEDANG ditugaskan & tidak di-ban)
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    $conversation = Conversation::find((int) $conversationId);

    return $conversation !== null && $conversation->isParticipant($user);
});
