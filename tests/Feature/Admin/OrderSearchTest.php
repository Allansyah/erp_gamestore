<?php

namespace Tests\Feature\Admin;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Pencarian pesanan panel admin: akun + joki + refund, dengan permission per bagian.
 */
class OrderSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $permissions = ['read finance', 'update joki/orders', 'read finance/refunds'];
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role = Role::findOrCreate('Administrator', 'web');
        $role->givePermissionTo($permissions);

        $admin = User::factory()->create();
        $admin->assignRole($role);

        return $admin;
    }

    private function akunId(string $judul): int
    {
        $gameId = DB::table('kategori_game')->insertGetId([
            'name' => 'Game', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('akun_game')->insertGetId([
            'game_id' => $gameId, 'judul' => $judul, 'status' => 'sold',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function jokiServiceId(): int
    {
        $gameId = DB::table('kategori_game')->insertGetId([
            'name' => 'ML', 'code' => 'ML', 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki', 'harga' => 1000,
            'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_admin_can_find_transaction_and_joki_order_by_number_or_buyer_email(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create([
            'name' => 'Pembeli CARI',
            'email' => 'pembeli-cari@example.test',
        ]);

        $trx = Transaction::create([
            'akun_game_id' => $this->akunId('Akun Unik CARI'),
            'user_id' => $buyer->id,
            'transaction_id' => 'INV-CARI-1',
            'xendit_invoice_id' => 'inv-cari-1',
            'amount' => 100000,
            'status' => 'paid',
        ]);

        $order = JokiOrder::create([
            'order_number' => 'JOKI-CARI-1',
            'user_id' => $buyer->id,
            'list_joki_id' => $this->jokiServiceId(),
            'service_snapshot' => ['judul' => 'Joki Unik CARI', 'game' => 'ML'],
            'game_user_id' => 'player-cari',
            'amount' => 50000,
            'payment_status' => 'paid',
            'status' => 'queued',
        ]);

        $this->actingAs($admin)->get('/cari-pesanan?q=INV-CARI-1')
            ->assertOk()
            ->assertSee('Akun Unik CARI')
            ->assertSee(route('finance.index', ['search_query' => $trx->transaction_id]), false);

        $this->actingAs($admin)->get('/cari-pesanan?q=pembeli-cari@example.test')
            ->assertOk()
            ->assertSee('JOKI-CARI-1')
            ->assertSee('Joki Unik CARI')
            ->assertSee(route('admin.joki-orders.show', $order), false);
    }

    public function test_joki_role_without_search_permissions_is_forbidden(): void
    {
        Permission::findOrCreate('read joki/orders', 'web');
        $role = Role::findOrCreate('Joki', 'web');
        $role->givePermissionTo('read joki/orders');
        $joki = User::factory()->create();
        $joki->assignRole($role);

        $this->actingAs($joki)->get('/cari-pesanan?q=INV-CARI-1')->assertForbidden();
    }

    public function test_regular_customer_is_denied(): void
    {
        Role::findOrCreate('Customer', 'web');
        $customer = User::factory()->create();
        $customer->assignRole('Customer');

        $response = $this->actingAs($customer)->get('/cari-pesanan?q=INV-CARI-1');

        $this->assertNotSame(200, $response->getStatusCode());
    }

    public function test_wildcard_query_does_not_dump_all_orders(): void
    {
        $admin = $this->admin();
        $buyer = User::factory()->create();

        Transaction::create([
            'akun_game_id' => $this->akunId('Akun Lain'),
            'user_id' => $buyer->id,
            'transaction_id' => 'INV-LAIN-1',
            'amount' => 100000,
            'status' => 'paid',
        ]);

        $this->actingAs($admin)->get('/cari-pesanan?q=%')
            ->assertOk()
            ->assertDontSee('INV-LAIN-1');

        $this->actingAs($admin)->get('/cari-pesanan?q=INV-%')
            ->assertOk()
            ->assertDontSee('INV-LAIN-1');
    }
}
