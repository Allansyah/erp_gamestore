<?php

namespace Tests\Feature\Customer;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * CX-01: "Pesanan Saya" menggabungkan akun & joki milik sendiri, dengan filter; menu user mengarah ke halaman nyata.
 */
class CustomerCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_page_shows_only_own_orders_with_tabs_and_filters(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now()]);
        $serviceId = DB::table('list_jokis')->insertGetId(['game_id' => $gameId, 'judul' => 'Joki', 'harga' => 1, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $akun = fn () => DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'Akun', 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);

        Transaction::create(['akun_game_id' => $akun(), 'user_id' => $me->id, 'transaction_id' => 'INV-MINE-PAID', 'amount' => 1, 'status' => 'paid']);
        Transaction::create(['akun_game_id' => $akun(), 'user_id' => $me->id, 'transaction_id' => 'INV-MINE-EXP', 'amount' => 1, 'status' => 'expired']);
        Transaction::create(['akun_game_id' => $akun(), 'user_id' => $other->id, 'transaction_id' => 'INV-OTHER', 'amount' => 1, 'status' => 'paid']);
        $base = ['list_joki_id' => $serviceId, 'service_snapshot' => ['judul' => 'Joki'], 'game_user_id' => 'x', 'amount' => 1, 'payment_status' => 'paid'];
        JokiOrder::create($base + ['order_number' => 'JOKI-MINE-RUN', 'user_id' => $me->id, 'status' => 'in_progress']);
        JokiOrder::create($base + ['order_number' => 'JOKI-MINE-DONE', 'user_id' => $me->id, 'status' => 'completed']);
        JokiOrder::create($base + ['order_number' => 'JOKI-OTHER', 'user_id' => $other->id, 'status' => 'completed']);

        $this->get('/pesanan-saya')->assertRedirect('/login');

        $this->actingAs($me)->get('/pesanan-saya')->assertOk()
            ->assertSee('INV-MINE-PAID')->assertSee('INV-MINE-EXP')->assertDontSee('INV-OTHER')->assertSee('Beri ulasan');
        $this->actingAs($me)->get('/pesanan-saya?jenis=akun&status=bermasalah')->assertOk()
            ->assertSee('INV-MINE-EXP')->assertDontSee('INV-MINE-PAID');
        $this->actingAs($me)->get('/pesanan-saya?jenis=joki')->assertOk()
            ->assertSee('JOKI-MINE-RUN')->assertSee('JOKI-MINE-DONE')->assertDontSee('JOKI-OTHER');
        $this->actingAs($me)->get('/pesanan-saya?jenis=joki&status=aktif')->assertOk()
            ->assertSee('JOKI-MINE-RUN')->assertDontSee('JOKI-MINE-DONE');
    }

    public function test_user_menu_links_to_real_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee(route('customer.orders'), false)->assertSee(route('profile.edit'), false)
            ->assertSee(route('chat.index'), false)->assertSee(route('reviews.mine'), false)
            ->assertSee(route('notifications.index'), false)->assertSee(route('refunds.index'), false);
    }
}
