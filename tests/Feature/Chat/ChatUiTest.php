<?php

namespace Tests\Feature\Chat;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Tampilan chat realtime: badge belum dibaca, status lawan bicara, dan inbox admin. */
class ChatUiTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $admin;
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
        $this->admin = User::factory()->create(['name' => 'Admin Toko']);
        $this->admin->assignRole('Administrator');
        $this->support = Conversation::forSupport($this->customer);
    }

    private function adminSendsTwoMessages(): void
    {
        $this->actingAs($this->admin)->postJson(route('chat.send', $this->support), ['body' => 'Halo kak'])->assertCreated();
        $this->actingAs($this->admin)->postJson(route('chat.send', $this->support), ['body' => 'Ada yang bisa dibantu?'])->assertCreated();
    }

    public function test_total_unread_tampil_di_beranda_setelah_admin_mengirim_dua_pesan(): void
    {
        $this->adminSendsTwoMessages();

        $html = $this->actingAs($this->customer)->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('data-chat-total', $html);
        $this->assertMatchesRegularExpression('/data-chat-total[^>]*>\s*2\s*<\/span>/', $html);
    }

    public function test_halaman_chat_memiliki_badge_dan_status_tanpa_teks_dibaca(): void
    {
        $this->adminSendsTwoMessages();

        $response = $this->actingAs($this->customer)->get('/chat')->assertOk();
        $response->assertSee('data-conv-unread="' . $this->support->id . '"', false);
        $response->assertSee('mjchat-presence-label', false);
        $response->assertSee('Admin', false);
        $response->assertDontSee('· Dibaca', false);
    }

    public function test_inbox_admin_termuat_dengan_daftar_yang_bisa_diperbarui(): void
    {
        $this->adminSendsTwoMessages();

        $this->actingAs($this->admin)->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee('chat-inbox-list', false);
    }
}
