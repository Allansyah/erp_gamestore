<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

/**
 * CHAT-01: satu percakapan per konteks — 'support' (customer ↔ admin, konsultasi) atau 'order' (per pesanan).
 * Akses dicek server-side di isParticipant(); tidak ada channel publik.
 */
class Conversation extends Model
{
    protected $fillable = ['key', 'type', 'user_id', 'subject_type', 'subject_id', 'last_message_at'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(ConversationRead::class);
    }

    public static function forSupport(User $customer): self
    {
        return self::firstOrCreate(['key' => 'support:' . $customer->id], ['type' => 'support', 'user_id' => $customer->id]);
    }

    public static function forSubject(JokiOrder|Transaction $subject): self
    {
        $kind = $subject instanceof JokiOrder ? 'joki' : 'akun';

        return self::firstOrCreate(['key' => "order:{$kind}:{$subject->getKey()}"], [
            'type' => 'order', 'user_id' => $subject->user_id,
            'subject_type' => $subject::class, 'subject_id' => $subject->getKey(),
        ]);
    }

    // Pengelola chat: Superuser/Administrator ('read cx/chat'); untuk order joki juga pengelola order joki
    public function isManagedBy(User $user): bool
    {
        return $user->can('read cx/chat')
            || ($this->subject instanceof JokiOrder && $user->can('update joki/orders'));
    }

    public function isParticipant(User $user): bool
    {
        if ($this->user_id === $user->id || $this->isManagedBy($user)) {
            return true;
        }

        // Penjoki: hanya percakapan order yang sedang ditugaskan kepadanya (dan tidak di-ban)
        return $this->subject instanceof JokiOrder && $this->subject->isWorkableBy($user);
    }

    public function title(): string
    {
        return match (true) {
            $this->type === 'support' => 'Bantuan & Konsultasi',
            $this->subject instanceof JokiOrder => 'Pesanan Joki ' . $this->subject->order_number,
            $this->subject instanceof Transaction => 'Pembelian Akun ' . $this->subject->transaction_id,
            default => 'Percakapan',
        };
    }

    // Tautan kembali ke detail pesanan sesuai sisi pengguna
    public function subjectUrl(User $viewer): ?string
    {
        $subject = $this->subject;
        $isCustomer = $viewer->id === $this->user_id;

        return match (true) {
            $subject instanceof JokiOrder => $isCustomer ? route('joki-orders.show', $subject) : route('admin.joki-orders.show', $subject),
            $subject instanceof Transaction => $isCustomer ? route('payment.history') : route('finance.index'),
            default => null,
        };
    }

    public function lastReadBy(User $user): int
    {
        return (int) $this->reads()->where('user_id', $user->id)->value('last_read_message_id');
    }

    public function unreadCountFor(User $user): int
    {
        return $this->messages()->where('id', '>', $this->lastReadBy($user))
            ->where(fn ($q) => $q->where('user_id', '!=', $user->id)->orWhereNull('user_id'))->count();
    }

    // true bila penanda baca maju (dipakai untuk menyiarkan centang biru)
    public function markReadBy(User $user, int $messageId): bool
    {
        $read = ConversationRead::firstOrCreate(['conversation_id' => $this->id, 'user_id' => $user->id]);
        if ($messageId > $read->last_read_message_id) {
            $read->update(['last_read_message_id' => $messageId]);

            return true;
        }

        return false;
    }

    // Semua yang boleh menerima siaran realtime percakapan ini: pembeli, penjoki aktif, pengelola chat
    public function realtimeRecipients(): Collection
    {
        $managers = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Superuser', 'Administrator']))
            ->where('status', 'active')->get();
        $worker = $this->subject instanceof JokiOrder ? $this->subject->assignee : null;

        return $managers->push($this->customer)->push($worker && ! $worker->isJokiBanned() ? $worker : null)
            ->filter()->unique('id')->values();
    }

    // Penerima notifikasi pesan baru (tanpa membanjiri: satu notifikasi belum-dibaca per percakapan, lihat Notify)
    public function notificationRecipients(User $sender): Collection
    {
        if ($sender->id !== $this->user_id) {
            return collect([$this->customer])->filter();
        }

        $worker = $this->subject instanceof JokiOrder ? $this->subject->assignee : null;
        if ($worker && ! $worker->isJokiBanned()) {
            return collect([$worker]);
        }

        return User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Superuser', 'Administrator']))
            ->where('status', 'active')->get();
    }
}
