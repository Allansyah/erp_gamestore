<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\JokiOrder;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Status online lawan bicara di chat (berdasarkan users.last_seen_at).
 * Pembeli melihat status tim toko (admin / penjoki order); staf melihat status pembeli.
 */
class ChatPresence
{
    public const ONLINE_WITHIN_SECONDS = 120;

    public static function for(Conversation $conversation, User $viewer): array
    {
        if ($viewer->id === $conversation->user_id && ! $viewer->isStaff()) {
            $ids = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Superuser', 'Administrator']))
                ->where('status', 'active')->pluck('id');
            if ($conversation->subject instanceof JokiOrder && $conversation->subject->assigned_user_id) {
                $ids->push($conversation->subject->assigned_user_id);
            }
            $lastSeen = User::whereIn('id', $ids)->max('last_seen_at');
            $who = 'Admin';
        } else {
            $lastSeen = User::whereKey($conversation->user_id)->value('last_seen_at');
            $who = 'Pembeli';
        }

        return self::describe($lastSeen ? Carbon::parse($lastSeen) : null, $who);
    }

    public static function describe(?Carbon $lastSeen, string $who): array
    {
        $online = $lastSeen && $lastSeen->gte(now()->subSeconds(self::ONLINE_WITHIN_SECONDS));

        return [
            'online' => (bool) $online,
            'label' => match (true) {
                $online => $who . ' online',
                $lastSeen !== null => $who . ' terakhir aktif ' . $lastSeen->locale('id')->diffForHumans(),
                default => $who . ' offline',
            },
        ];
    }
}
