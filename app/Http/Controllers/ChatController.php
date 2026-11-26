<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Http\Request;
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

        return view($isCustomerView ? 'chat.index' : 'chat.admin-show', [
            'conversation' => $conversation, 'conversations' => $conversations, 'title' => $title,
            'backUrl' => $backUrl, 'support' => $isCustomerView ? Conversation::forSupport($user) : null,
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

        if ($messages->isNotEmpty()) {
            $conversation->markReadBy($user, (int) $messages->max('id'));
        }
        Notify::markRefRead($user, 'chat:' . $conversation->id);

        // Status dibaca: pesan saya sudah dibaca peserta lain bila penanda baca mereka ≥ id pesan
        $othersRead = (int) $conversation->reads()->where('user_id', '!=', $user->id)->max('last_read_message_id');

        return response()->json([
            'messages' => $messages->map(fn (ChatMessage $m) => $this->present($m, $conversation, $user, $othersRead)),
            'has_more' => $hasMore ?? null,
            'others_read' => $othersRead,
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

        return response()->json(['message' => $this->present($message->load('user:id,name'), $conversation, $user, 0)], 201);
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
        $conversations->getCollection()->each(fn (Conversation $c) => $c->unread = $c->unreadCountFor($user));

        return view('chat.inbox', compact('conversations', 'title'));
    }

    private function present(ChatMessage $m, Conversation $conversation, User $viewer, int $othersRead): array
    {
        $sender = $m->user;
        $role = match (true) {
            ! $sender => 'Sistem',
            $sender->id === $conversation->user_id => 'Pembeli',
            $conversation->subject instanceof JokiOrder && $conversation->subject->assigned_user_id === $sender->id => 'Penjoki',
            default => 'Admin',
        };

        return [
            'id' => $m->id,
            'mine' => $m->user_id === $viewer->id,
            'sender' => $sender?->name ?? 'Sistem',
            'role' => $role,
            'body' => $m->body,
            'time' => $m->created_at->format('d M H:i'),
            'attachment_url' => $m->attachment_path ? route('chat.attachment', [$conversation, $m]) : null,
            'read' => $m->user_id === $viewer->id && $othersRead >= $m->id,
        ];
    }
}
