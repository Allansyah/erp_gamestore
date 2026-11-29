<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Notifikasi toast toko: tampil sekali, berhasil hilang sendiri, gagal bertahan, teks di-escape. */
class ToastNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_messages_render_once_as_toasts(): void
    {
        $html = $this->withSession(['success' => 'Uji pesan berhasil', 'error' => 'Uji pesan gagal'])
            ->get('/accounts')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Uji pesan berhasil'));
        $this->assertSame(1, substr_count($html, 'Uji pesan gagal'));
        $this->assertStringContainsString('data-timeout="5000" role="status"', $html);
        $this->assertStringContainsString('data-timeout="0" role="alert"', $html);
    }

    public function test_account_area_page_shows_flash_only_once(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)->withSession(['success' => 'Refund berhasil diajukan uji'])
            ->get('/refund')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Refund berhasil diajukan uji'));
    }

    public function test_named_status_maps_to_text_and_unknown_status_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['status' => 'profile-updated'])->get('/profile')
            ->assertOk()->assertSee('Data diri berhasil disimpan.');

        $this->withSession(['status' => 'Teks status bebas dari halaman lain'])->get('/accounts')
            ->assertOk()->assertDontSee('Teks status bebas dari halaman lain');
    }

    public function test_toast_text_is_escaped(): void
    {
        $this->withSession(['error' => '<img src=x onerror=alert(1)>'])->get('/accounts')
            ->assertOk()->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
