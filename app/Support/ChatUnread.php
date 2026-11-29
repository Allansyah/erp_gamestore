<?php

namespace App\Support;

use App\Models\JokiOrder;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Hitung pesan chat belum dibaca dalam SATU query (menggantikan hitung per percakapan / N+1).
 * Lingkup percakapan per peran: pengelola chat = semua; penjoki = order yang ditugaskan; pembeli = miliknya.
 */
class ChatUnread
{
    /** @return array<int,int> conversation_id => jumlah belum dibaca */
    public static function forConversations(User $user, iterable $conversationIds): array
    {
        $ids = collect($conversationIds)->map(fn ($id) => (int) $id)->filter()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        return self::base($user)->whereIn('m.conversation_id', $ids)
            ->groupBy('m.conversation_id')
            ->pluck(DB::raw('count(*)'), 'm.conversation_id')
            ->map(fn ($n) => (int) $n)->all();
    }

    public static function total(User $user): int
    {
        $query = self::base($user);

        if ($user->can('read cx/chat')) {
            // pengelola chat: semua percakapan
        } elseif ($user->isStaff()) {
            $orderIds = JokiOrder::where('assigned_user_id', $user->id)->pluck('id');
            $query->where('c.subject_type', JokiOrder::class)->whereIn('c.subject_id', $orderIds);
        } else {
            $query->where('c.user_id', $user->id);
        }

        return (int) $query->count();
    }

    private static function base(User $user): Builder
    {
        return DB::table('chat_messages as m')
            ->join('conversations as c', 'c.id', '=', 'm.conversation_id')
            ->leftJoin('conversation_reads as r', fn ($j) => $j->on('r.conversation_id', '=', 'c.id')->where('r.user_id', '=', $user->id))
            ->whereRaw('m.id > coalesce(r.last_read_message_id, 0)')
            ->where(fn ($w) => $w->whereNull('m.user_id')->orWhere('m.user_id', '!=', $user->id));
    }
}
