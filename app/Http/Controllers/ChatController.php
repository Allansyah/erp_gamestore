<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use App\Events\Chat\InboxUpdated;
use App\Events\Chat\MessageCreated;
use App\Events\Chat\ReceiptUpdated;
use App\Support\ChatPresence;
use App\Support\ChatUnread;
use App\Support\Realtime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Phase 4 / CHAT-01..03 — chat HTTP + polling (keputusan owner: tanpa server realtime).
 * Pesan disimpan di MySQL; setiap aksi (baca/kirim/unduh) mengecek keanggotaan percakapan.
 */
class ChatController extends Controller
{
    private const PAGE = 30;

    // Customer: daftar percakapan + bantuan. Staf pengelola diarahkan ke inbox admin.
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->can('read cx/chat')) {
            return redirect()->route('admin.chat.index');
        }

        $support = Conversation::forSupport($user);
        $conversations = Conversation::with('subject')->where('user_id', $user->id)
            ->orderByRaw('last_message_at is null')->latest('last_message_at')->latest('id')->get();

        return view('chat.index', [
            'conversations' => $conversations, 'support' => $support, 'conversation' => $support,
            'title' => $support->title(), 'backUrl' => null,
            'unread' => ChatUnread::forConversations($user, $conversations->pluck('id')->push($support->id)),
            'presence' => ChatPresence::for($support, $user),
        ]);
    }

    // Buka/buat percakapan untuk pesanan (kind = joki|akun)
    public function openSubject(Request $request, string $kind, int $id)
    {
        $subject = $kind === 'joki' ? JokiOrder::findOrFail($id) : Transaction::findOrFail($id);
        $conversation = Conversation::forSubject($subject);
        abort_unless($conversation->isParticipant($request->user()), 403);

        return redirect()->route('chat.show', $conversation);
    }

    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);
        $conversation->load(['customer', 'subject']);
        $title = $conversation->title();
        $backUrl = $conversation->subjectUrl($user);

        $isCustomerView = $conversation->user_id === $user->id && ! $user->isStaff();
        $conversations = $isCustomerView
            ? Conversation::with('subject')->where('user_id', $user->id)->orderByRaw('last_message_at is null')->latest('last_message_at')->get()
            : collect();

        $support = $isCustomerView ? Conversation::forSupport($user) : null;

        return view($isCustomerView ? 'chat.index' : 'chat.admin-show', [
            'conversation' => $conversation, 'conversations' => $conversations, 'title' => $title,
            'backUrl' => $backUrl, 'support' => $support,
            'unread' => $isCustomerView ? ChatUnread::forConversations($user, $conversations->pluck('id')->push($support->id)) : [],
            'presence' => ChatPresence::for($conversation, $user),
        ]);
    }

    // JSON: ?after=ID → pesan baru (polling); ?before=ID → riwayat lebih lama (paginasi). Menandai sudah dibaca.
    public function messages(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);

        $query = $conversation->messages()->with('user:id,name');
        if ($request->filled('after')) {
            $messages = $query->where('id', '>', $request->integer('after'))->orderBy('id')->limit(100)->get();
        } else {
            $query->when($request->filled('before'), fn ($q) => $q->where('id', '<', $request->integer('before')));
            $messages = $query->orderByDesc('id')->limit(self::PAGE + 1)->get();
            $hasMore = $messages->count() > self::PAGE;
            $messages = $messages->take(self::PAGE)->reverse()->values();
        }

        // ?peek=1: tab chat terbuka tapi tidak sedang dilihat → pesan hanya "sampai" (✓✓ abu), BUKAN dibaca
        if ($request->boolean('peek')) {
            $fromOthers = $messages->where('user_id', '!=', $user->id)->max('id');
            if ($fromOthers) {
                $this->recordDelivered($conversation, $user, (int) $fromOthers);
            }
        } else {
            if ($messages->isNotEmpty() && $conversation->markReadBy($user, (int) $messages->max('id'))) {
                // Centang biru realtime untuk pengirim
                Realtime::send(new ReceiptUpdated($conversation->id, $user->id, 'read', (int) $messages->max('id')));
            }
            Notify::markRefRead($user, 'chat:' . $conversation->id);
        }

        // Status: pesan saya "dibaca"/"sampai" bila penanda peserta lain ≥ id pesan
        $othersRead = (int) $conversation->reads()->where('user_id', '!=', $user->id)->max('last_read_message_id');
        $othersDelivered = max($othersRead, $this->othersDelivered($conversation, $user));

        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $m) => $this->present($m, $conversation, $user, $othersRead, $othersDelivered)),
            'has_more' => $hasMore ?? null,
            'others_read' => $othersRead,
            'others_delivered' => $othersDelivered,
            'presence' => ChatPresence::for($conversation, $user),
        ]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $body = isset($data['body']) ? trim($data['body']) : null;

        if (ChatMessage::looksSensitive($body)) {
            return response()->json(['message' => 'Demi keamanan, jangan kirim password, PIN atau kode OTP lewat chat.'], 422);
        }

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('chat/' . $conversation->id, 'local')
            : null;

        $message = DB::transaction(function () use ($conversation, $user, $body, $path) {
            $message = $conversation->messages()->create(['user_id' => $user->id, 'body' => $body ?: null, 'attachment_path' => $path]);
            $conversation->update(['last_message_at' => $message->created_at]);

            return $message;
        });
        $conversation->markReadBy($user, $message->id);

        // Satu notifikasi belum-dibaca per percakapan per penerima (tidak membanjiri), tanpa email
        $preview = $body ? Str::limit($body, 80) : '[gambar]';
        $conversation->notificationRecipients($user)->reject(fn (User $u) => $u->id === $user->id)
            ->each(fn (User $recipient) => Notify::user($recipient, new SystemNotification(
                'chat', 'Pesan baru: ' . $conversation->title(), $user->name . ': ' . $preview,
                route('chat.show', $conversation), false, 'chat:' . $conversation->id,
            )));

        $message->load('user:id,name');

        // Realtime: pesan ke kanal percakapan + angka belum dibaca ke tiap penerima (gagal siaran tidak menggagalkan kirim)
        Realtime::send(new MessageCreated($conversation->id, $this->present($message, $conversation, null, 0, 0)));
        $conversation->realtimeRecipients()->reject(fn (User $u) => $u->id === $user->id)
            ->each(fn (User $recipient) => Realtime::send(new InboxUpdated($recipient->id, [
                'conversation_id' => $conversation->id,
                'title' => $conversation->title(),
                'preview' => $user->name . ': ' . $preview,
                'url' => route('chat.show', $conversation),
                'unread' => ChatUnread::forConversations($recipient, [$conversation->id])[$conversation->id] ?? 0,
                'total_unread' => ChatUnread::total($recipient),
                'message_id' => $message->id,
            ])));

        return response()->json(['message' => $this->present($message, $conversation, $user, 0, 0)], 201);
    }

    // Klien penerima mengonfirmasi pesan sudah SAMPAI di perangkatnya (centang dua abu-abu)
    public function delivered(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->isParticipant($user), 403);
        $messageId = (int) $request->validate(['message_id' => ['required', 'integer', 'min:1']])['message_id'];
        $this->recordDelivered($conversation, $user, min($messageId, (int) $conversation->messages()->max('id')));

        return response()->noContent();
    }

    private function recordDelivered(Conversation $conversation, User $user, int $messageId): void
    {
        $key = 'chat:delivered:' . $conversation->id;
        $map = Cache::get($key, []);
        if ($messageId > ($map[$user->id] ?? 0)) {
            $map[$user->id] = $messageId;
            Cache::put($key, $map, now()->addDays(7));
            Realtime::send(new ReceiptUpdated($conversation->id, $user->id, 'delivered', $messageId));
        }
    }

    private function othersDelivered(Conversation $conversation, User $viewer): int
    {
        $map = Cache::get('chat:delivered:' . $conversation->id, []);
        unset($map[$viewer->id]);

        return $map ? (int) max($map) : 0;
    }

    // Lampiran privat: hanya peserta percakapan
    public function attachment(Request $request, Conversation $conversation, ChatMessage $message)
    {
        abort_unless($conversation->isParticipant($request->user()), 403);
        abort_unless($message->conversation_id === $conversation->id && $message->attachment_path, 404);
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response($message->attachment_path);
    }

    // Admin: inbox semua percakapan (Superuser/Administrator)
    public function inbox(Request $request)
    {
        Gate::authorize('read cx/chat');
        $user = $request->user();
        $title = 'Inbox Chat';

        $query = Conversation::with(['customer', 'subject'])->whereNotNull('last_message_at')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('customer', fn ($c) => $c->where('name', 'like', '%' . $request->q . '%')->orWhere('email', 'like', '%' . $request->q . '%')));

        if ($request->boolean('unread')) {
            $query->whereExists(fn ($q) => $q->from('chat_messages')->whereColumn('chat_messages.conversation_id', 'conversations.id')
                ->where('chat_messages.user_id', '!=', $user->id)
                ->whereRaw('chat_messages.id > coalesce((select last_read_message_id from conversation_reads where conversation_reads.conversation_id = conversations.id and conversation_reads.user_id = ?), 0)', [$user->id]));
        }

        $conversations = $query->latest('last_message_at')->paginate(25)->withQueryString();
        $unread = ChatUnread::forConversations($user, $conversations->getCollection()->pluck('id'));
        $conversations->getCollection()->each(fn (Conversation $c) => $c->unread = $unread[$c->id] ?? 0);

        return view('chat.inbox', compact('conversations', 'title'));
    }

    private function present(ChatMessage $m, Conversation $conversation, ?User $viewer, int $othersRead, int $othersDelivered = 0): array
    {
        $sender = $m->user;
        $role = match (true) {
            ! $sender => 'Sistem',
            $sender->id === $conversation->user_id => 'Pembeli',
            $conversation->subject instanceof JokiOrder && $conversation->subject->assigned_user_id === $sender->id => 'Penjoki',
            default => 'Admin',
        };

        $mine = $viewer && $m->user_id === $viewer->id;

        return [
            'id' => $m->id,
            'sender_id' => $m->user_id,
            'mine' => $mine,
            // Centang: sent (✓) · delivered (✓✓ abu) · read (✓✓ biru) — hanya bermakna untuk pesan sendiri
            'status' => ! $mine ? null : ($othersRead >= $m->id ? 'read' : ($othersDelivered >= $m->id ? 'delivered' : 'sent')),
            'sender' => $sender?->name ?? 'Sistem',
            'role' => $role,
            'body' => $m->body,
            'time' => $m->created_at->format('d M H:i'),
            'attachment_url' => $m->attachment_path ? route('chat.attachment', [$conversation, $m]) : null,
            'read' => $mine && $othersRead >= $m->id,
        ];
    }
}
