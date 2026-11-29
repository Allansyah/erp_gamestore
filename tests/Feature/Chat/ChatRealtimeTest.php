<?php

namespace Tests\Feature\Chat;

use App\Events\Chat\InboxUpdated;
use App\Events\Chat\MessageCreated;
use App\Events\Chat\ReceiptUpdated;
use App\Models\Conversation;
use App\Models\User;
use App\Support\ChatUnread;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Chat realtime: siaran pesan, centang (sent/delivered/read), angka belum dibaca, status online. */
class ChatRealtimeTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
    private User $other;
    private Conversation $support;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Customer', 'web');
        foreach (['read cx', 'read cx/chat'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read cx', 'read cx/chat']);

        $this->customer = User::factory()->create(['name' => 'Pembeli A']);
        $this->customer->assignRole('Customer');
        $this->other = User::factory()->create(['name' => 'Pembeli B']);
        $this->other->assignRole('Customer');
        $this->admin = User::factory()->create(['name' => 'Admin Toko']);
        $this->admin->assignRole('Administrator');
        $this->support = Conversation::forSupport($this->customer);
    }

    private function send(User $as, string $body)
    {
        return $this->actingAs($as)->postJson(route('chat.send', $this->support), ['body' => $body]);
    }

    public function test_sending_broadcasts_message_and_inbox_update_to_recipients_only(): void
    {
        Event::fake([MessageCreated::class, InboxUpdated::class, ReceiptUpdated::class]);

        $this->send($this->customer, 'Halo admin')->assertCreated()->assertJsonPath('message.status', 'sent');

        Event::assertDispatched(MessageCreated::class, fn ($e) => $e->conversationId === $this->support->id
            && $e->message['body'] === 'Halo admin' && $e->message['sender_id'] === $this->customer->id && $e->message['mine'] === false);
        Event::assertDispatched(InboxUpdated::class, fn ($e) => $e->userId === $this->admin->id
            && $e->payload['unread'] === 1 && $e->payload['total_unread'] === 1);
        Event::assertNotDispatched(InboxUpdated::class, fn ($e) => $e->userId === $this->customer->id);
        Event::assertNotDispatched(InboxUpdated::class, fn ($e) => $e->userId === $this->other->id);
    }

    public function test_read_and_delivered_ticks(): void
    {
        Event::fake([MessageCreated::class, InboxUpdated::class, ReceiptUpdated::class]);
        $id = $this->send($this->customer, 'Cek status')->json('message.id');

        // Sampai di perangkat admin → centang dua abu-abu
        $this->actingAs($this->admin)->postJson(route('chat.delivered', $this->support), ['message_id' => $id])->assertNoContent();
        Event::assertDispatched(ReceiptUpdated::class, fn ($e) => $e->type === 'delivered' && $e->messageId === $id && $e->userId === $this->admin->id);
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))->assertJsonPath('messages.0.status', 'delivered');

        // Admin membuka chat → dibaca (centang biru) + siaran
        $this->actingAs($this->admin)->getJson(route('chat.messages', $this->support))->assertOk();
        Event::assertDispatched(ReceiptUpdated::class, fn ($e) => $e->type === 'read' && $e->messageId === $id);
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))->assertJsonPath('messages.0.status', 'read');
    }

    public function test_hidden_tab_peek_marks_delivered_not_read(): void
    {
        Event::fake([MessageCreated::class, InboxUpdated::class, ReceiptUpdated::class]);
        $id = $this->send($this->customer, 'Dikirim saat admin di tab lain')->json('message.id');

        // Tab admin terbuka tapi tidak dilihat → hanya "sampai"
        $this->actingAs($this->admin)->getJson(route('chat.messages', $this->support) . '?peek=1')->assertOk();
        Event::assertDispatched(ReceiptUpdated::class, fn ($e) => $e->type === 'delivered' && $e->messageId === $id);
        Event::assertNotDispatched(ReceiptUpdated::class, fn ($e) => $e->type === 'read');
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))->assertJsonPath('messages.0.status', 'delivered');
        $this->assertSame(1, ChatUnread::total($this->admin), 'Mengintip tidak boleh mengurangi angka belum dibaca');

        // Admin kembali ke tab (dilihat) → baru dibaca (centang biru)
        $this->actingAs($this->admin)->getJson(route('chat.messages', $this->support))->assertOk();
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))->assertJsonPath('messages.0.status', 'read');
        $this->assertSame(0, ChatUnread::total($this->admin));
    }

    public function test_non_participant_cannot_mark_delivered(): void
    {
        $id = $this->send($this->customer, 'Rahasia')->json('message.id');
        $this->actingAs($this->other)->postJson(route('chat.delivered', $this->support), ['message_id' => $id])->assertForbidden();
    }

    public function test_unread_counts_in_one_query_and_reset_after_reading(): void
    {
        $this->send($this->admin, 'Balasan 1');
        $this->send($this->admin, 'Balasan 2');

        $this->assertSame(2, ChatUnread::total($this->customer));
        $this->assertSame([$this->support->id => 2], ChatUnread::forConversations($this->customer, [$this->support->id]));
        $this->assertSame(0, ChatUnread::total($this->other));

        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))->assertOk();
        $this->assertSame(0, ChatUnread::total($this->customer));
    }

    public function test_presence_reports_admin_online_and_last_seen_is_tracked(): void
    {
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))
            ->assertJsonPath('presence.online', false);

        // Admin membuka halaman apa pun → last_seen_at tercatat (middleware)
        $this->actingAs($this->admin)->get(route('chat.messages', $this->support));
        $this->assertNotNull($this->admin->fresh()->last_seen_at);

        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))
            ->assertJsonPath('presence.online', true)->assertJsonPath('presence.label', 'Admin online');

        DB::table('users')->where('id', $this->admin->id)->update(['last_seen_at' => now()->subMinutes(10)]);
        $this->actingAs($this->customer)->getJson(route('chat.messages', $this->support))
            ->assertJsonPath('presence.online', false);
    }

    public function test_send_still_succeeds_when_realtime_server_is_down(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.host' => '127.0.0.1', 'broadcasting.connections.reverb.options.port' => 1]);

        $this->send($this->customer, 'Tetap terkirim')->assertCreated();
        $this->assertDatabaseHas('chat_messages', ['body' => 'Tetap terkirim']);
    }
}
