<?php

namespace Tests\Feature\Chat;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 4 — CHAT-01..03: percakapan per konteks, isolasi akses, unread/read, paginasi, lampiran privat, blok password/OTP.
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $other;
    private User $admin;
    private User $joki;
    private User $otherJoki;
    private JokiOrder $order;
    private Transaction $tx;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Superuser', 'web');
        foreach (['read cx', 'read cx/chat', 'read joki/orders', 'update joki/orders'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        Role::findOrCreate('Administrator', 'web')->givePermissionTo(['read cx', 'read cx/chat', 'read joki/orders', 'update joki/orders']);

        $this->customer = User::factory()->create(['name' => 'Pembeli A']);
        $this->customer->assignRole('Customer');
        $this->other = User::factory()->create(['name' => 'Pembeli B']);
        $this->other->assignRole('Customer');
        $this->admin = User::factory()->create(['name' => 'Admin']);
        $this->admin->assignRole('Administrator');
        $this->joki = User::factory()->create(['name' => 'Penjoki 1']);
        $this->joki->assignRole('Joki');
        $this->otherJoki = User::factory()->create(['name' => 'Penjoki 2']);
        $this->otherJoki->assignRole('Joki');

        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $serviceId = DB::table('list_jokis')->insertGetId(['game_id' => $gameId, 'judul' => 'Joki', 'harga' => 50000, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->order = JokiOrder::create([
            'order_number' => 'JOKI-CHAT-1', 'user_id' => $this->customer->id, 'list_joki_id' => $serviceId, 'service_snapshot' => ['judul' => 'Joki'],
            'game_user_id' => 'x', 'amount' => 50000, 'payment_status' => 'paid', 'status' => 'in_progress', 'assigned_user_id' => $this->joki->id,
        ]);
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'Akun', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);
        $this->tx = Transaction::create(['akun_game_id' => $akunId, 'user_id' => $this->customer->id, 'transaction_id' => 'INV-CHAT', 'amount' => 10000, 'status' => 'paid']);
    }

    private function orderConversation(): Conversation
    {
        $this->actingAs($this->customer)->get("/chat/pesanan/joki/{$this->order->id}")->assertRedirect();

        return Conversation::where('key', "order:joki:{$this->order->id}")->firstOrFail();
    }

    private function send(User $user, Conversation $c, array $data)
    {
        return $this->actingAs($user)->postJson("/chat/{$c->id}/pesan", $data);
    }

    public function test_customer_support_conversation_and_admin_reply_with_unread_and_read_status(): void
    {
        $this->actingAs($this->customer)->get('/chat')->assertOk()->assertSee('Bantuan &amp; Konsultasi', false);
        $support = Conversation::where('key', 'support:' . $this->customer->id)->firstOrFail();

        $this->send($this->customer, $support, ['body' => 'Halo, akun ML ready?'])->assertCreated()->assertJsonPath('message.mine', true);

        // Admin: muncul di inbox dengan badge belum dibaca + notifikasi
        $this->actingAs($this->admin)->get('/cx/chat?unread=1')->assertOk()->assertSee('Pembeli A')->assertSee('data-conv-unread', false)->assertSee('badge-circle badge-success', false); // badge angka gaya WhatsApp (sebelumnya "1 baru")
        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        // Pesan kedua tidak membuat notifikasi baru (belum dibaca → digabung)
        $this->send($this->customer, $support, ['body' => 'Saya tunggu ya'])->assertCreated();
        $this->assertSame(1, $this->admin->unreadNotifications()->count());

        // Admin membuka → ditandai dibaca, notifikasi chat ikut dibaca
        $this->actingAs($this->admin)->getJson("/chat/{$support->id}/pesan")->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.role', 'Pembeli');
        $this->assertSame(0, $support->unreadCountFor($this->admin));
        $this->assertSame(0, $this->admin->unreadNotifications()->count());

        $this->send($this->admin, $support, ['body' => 'Ready kak'])->assertCreated();
        $this->assertSame(1, $this->customer->unreadNotifications()->count());

        // Customer: pesan miliknya berstatus dibaca; polling ?after hanya mengambil pesan baru
        $first = $support->messages()->orderBy('id')->first();
        $res = $this->actingAs($this->customer)->getJson("/chat/{$support->id}/pesan?after={$first->id}")->assertOk();
        $res->assertJsonCount(2, 'messages')->assertJsonPath('messages.1.body', 'Ready kak')->assertJsonPath('messages.1.role', 'Admin');
        $this->actingAs($this->customer)->getJson("/chat/{$support->id}/pesan")->assertJsonPath('messages.0.read', true);
    }

    public function test_conversations_are_isolated_between_customers_and_workers(): void
    {
        $conversation = $this->orderConversation();
        $this->send($this->customer, $conversation, ['body' => 'Sudah sampai mana bang?'])->assertCreated();

        // Customer lain & penjoki lain: ditolak di semua endpoint
        foreach ([$this->other, $this->otherJoki] as $intruder) {
            $this->actingAs($intruder)->get("/chat/{$conversation->id}")->assertForbidden();
            $this->actingAs($intruder)->getJson("/chat/{$conversation->id}/pesan")->assertForbidden();
            $this->send($intruder, $conversation, ['body' => 'nyusup'])->assertForbidden();
            $this->actingAs($intruder)->get("/chat/pesanan/joki/{$this->order->id}")->assertForbidden();
        }
        $this->actingAs($this->other)->get("/chat/pesanan/akun/{$this->tx->id}")->assertForbidden();

        // Penjoki yang ditugaskan bisa membalas & mendapat notifikasi pesan pembeli; inbox admin tetap tertutup
        $this->assertSame(1, $this->joki->unreadNotifications()->count());
        $this->send($this->joki, $conversation, ['body' => 'Sudah Epic 2 kak'])->assertCreated();
        $this->actingAs($this->joki)->get('/cx/chat')->assertForbidden();

        // Penjoki diganti → kehilangan akses
        $this->order->update(['assigned_user_id' => $this->otherJoki->id]);
        $this->actingAs($this->joki)->getJson("/chat/{$conversation->id}/pesan")->assertForbidden();
        $this->actingAs($this->otherJoki)->getJson("/chat/{$conversation->id}/pesan")->assertOk()->assertJsonCount(2, 'messages');

        // Pesan tidak tercampur antar percakapan
        $this->actingAs($this->customer)->get("/chat/pesanan/akun/{$this->tx->id}");
        $akun = Conversation::where('key', "order:akun:{$this->tx->id}")->firstOrFail();
        $this->actingAs($this->customer)->getJson("/chat/{$akun->id}/pesan")->assertJsonCount(0, 'messages');
    }

    public function test_password_and_otp_are_blocked_but_normal_text_is_not(): void
    {
        $support = Conversation::forSupport($this->customer);

        foreach (['password: rahasia123', 'Kata sandi = abcd1234', 'kode OTP nya 123456', 'PIN 4321'] as $text) {
            $this->send($this->customer, $support, ['body' => $text])->assertStatus(422);
        }
        $this->assertSame(0, ChatMessage::count());

        $this->send($this->customer, $support, ['body' => 'Saya lupa password, bisa dibantu reset lewat email?'])->assertCreated();
        $this->send($this->customer, $support, ['body' => 'Pass this to admin please'])->assertCreated();
    }

    public function test_image_attachment_is_validated_and_private(): void
    {
        $conversation = $this->orderConversation();

        $this->send($this->customer, $conversation, ['attachment' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream')])->assertStatus(422);
        $this->send($this->customer, $conversation, ['attachment' => UploadedFile::fake()->image('big.png')->size(6000)])->assertStatus(422);
        $this->send($this->customer, $conversation, [])->assertStatus(422);

        $id = $this->send($this->customer, $conversation, ['attachment' => UploadedFile::fake()->image('rank.png')])->assertCreated()->json('message.id');
        $message = ChatMessage::findOrFail($id);
        $this->assertStringStartsWith("chat/{$conversation->id}/", $message->attachment_path);

        $this->actingAs($this->joki)->get("/chat/{$conversation->id}/lampiran/{$id}")->assertOk();
        $this->actingAs($this->other)->get("/chat/{$conversation->id}/lampiran/{$id}")->assertForbidden();

        // Pesan dari percakapan lain tidak bisa diunduh lewat percakapan ini
        $support = Conversation::forSupport($this->other);
        $this->actingAs($this->other)->get("/chat/{$support->id}/lampiran/{$id}")->assertNotFound();
    }

    public function test_history_is_paginated(): void
    {
        $support = Conversation::forSupport($this->customer);
        for ($i = 1; $i <= 35; $i++) {
            $support->messages()->create(['user_id' => $this->customer->id, 'body' => "pesan {$i}"]);
        }

        $page = $this->actingAs($this->admin)->getJson("/chat/{$support->id}/pesan")->assertOk()
            ->assertJsonCount(30, 'messages')->assertJsonPath('has_more', true)->assertJsonPath('messages.29.body', 'pesan 35');
        $oldest = $page->json('messages.0.id');

        $this->actingAs($this->admin)->getJson("/chat/{$support->id}/pesan?before={$oldest}")->assertOk()
            ->assertJsonCount(5, 'messages')->assertJsonPath('has_more', false)->assertJsonPath('messages.0.body', 'pesan 1');
    }

    public function test_unverified_customer_cannot_send(): void
    {
        $unverified = User::factory()->unverified()->create();
        $support = Conversation::forSupport($unverified);

        $this->send($unverified, $support, ['body' => 'halo'])->assertForbidden();
        $this->assertSame(0, ChatMessage::count());
    }

    public function test_banned_worker_loses_chat_access(): void
    {
        $conversation = $this->orderConversation();
        $this->joki->forceFill(['joki_banned_at' => now()])->save();

        $this->actingAs($this->joki->fresh())->getJson("/chat/{$conversation->id}/pesan")->assertForbidden();
    }
}
