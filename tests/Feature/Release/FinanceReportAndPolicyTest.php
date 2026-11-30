<?php

namespace Tests\Feature\Release;

use App\Models\JokiOrder;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Finance\AccountCostBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 5: laporan keuangan gabungan (omzet/refund/bersih/margin, pending terpisah), KPI, ekspor; halaman kebijakan & SEO dasar.
 */
class FinanceReportAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('Superuser', 'web');
        Permission::findOrCreate('read finance/report', 'web');
        Role::findOrCreate('Administrator', 'web')->givePermissionTo('read finance/report');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');

        $buyer = User::factory()->create(['email' => 'buyer@example.test']);
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'ML', 'code' => 'ML', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $akun = fn (int $beli) => DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'A', 'harga_beli' => $beli, 'harga_jual' => 0, 'status' => 'sold', 'created_at' => now(), 'updated_at' => now()]);

        // Akun: 100rb terjual (modal 70rb), 50rb direfund (modal 30rb, tidak dihitung margin), 999rb masih pending
        Transaction::create(['akun_game_id' => $akun(70000), 'user_id' => $buyer->id, 'transaction_id' => 'INV-A', 'amount' => 100000, 'paid_amount' => 100000, 'status' => 'paid', 'paid_at' => now()]);
        Transaction::create(['akun_game_id' => $akun(30000), 'user_id' => $buyer->id, 'transaction_id' => 'INV-B', 'amount' => 50000, 'paid_amount' => 50000, 'status' => 'refunded',
            'paid_at' => now(), 'refund_amount' => 50000, 'refunded_at' => now(), 'refund_reference' => 'TRF-B']);
        Transaction::create(['akun_game_id' => $akun(1), 'user_id' => $buyer->id, 'transaction_id' => 'INV-PENDING', 'amount' => 999000, 'status' => 'pending']);
        // Bulan lalu: tidak masuk periode default
        Transaction::create(['akun_game_id' => $akun(1), 'user_id' => $buyer->id, 'transaction_id' => 'INV-OLD', 'amount' => 777000, 'paid_amount' => 777000, 'status' => 'paid', 'paid_at' => now()->subMonths(2)]);

        AccountCostBackfill::run();

        $serviceId = DB::table('list_jokis')->insertGetId(['game_id' => $gameId, 'judul' => 'Joki', 'harga' => 1, 'status' => 'ready', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $base = ['user_id' => $buyer->id, 'list_joki_id' => $serviceId, 'service_snapshot' => ['judul' => 'Joki'], 'game_user_id' => 'x'];
        JokiOrder::create($base + ['order_number' => 'JOKI-R1', 'amount' => 40000, 'paid_amount' => 40000, 'payment_status' => 'paid', 'paid_at' => now(), 'status' => 'completed', 'completed_at' => now()]);
        JokiOrder::create($base + ['order_number' => 'JOKI-R2', 'amount' => 20000, 'paid_amount' => 20000, 'payment_status' => 'refunded', 'paid_at' => now(),
            'status' => 'cancelled', 'cancelled_at' => now(), 'refund_amount' => 20000, 'refunded_at' => now(), 'refund_reference' => 'TRF-J']);
    }

    public function test_report_totals_separate_refunds_pending_and_margin(): void
    {
        $res = $this->actingAs($this->admin)->get('/finance/report')->assertOk()->assertSee('finance-monthly-chart', false)->assertSeeText('Hari ini')->assertSeeText('Gaji penjoki dibayar owner di luar sistem');

        $res->assertSee('Rp 150.000')   // omzet akun (100rb + 50rb)
            ->assertSee('Rp 100.000')   // bersih akun
            ->assertSee('Rp 70.000')    // modal akun terjual
            ->assertSee('Rp 30.000')    // estimasi margin akun
            ->assertSee('Rp 60.000')    // omzet joki
            ->assertSee('Rp 210.000')   // omzet total
            ->assertSee('Rp 140.000')   // bersih total
            ->assertSee('Rp 999.000')   // pending ditampilkan terpisah
            ->assertDontSee('Rp 777.000') // di luar periode
            ->assertSee('50,0%');        // penyelesaian joki 1 selesai ÷ (1 + 1 batal)
    }

    public function test_export_contains_payments_and_refunds_of_both_lines_and_is_logged(): void
    {
        $csv = $this->actingAs($this->admin)->get('/finance/report/export')->assertOk()->streamedContent();

        foreach (['INV-A', 'INV-B', 'TRF-B', 'JOKI-R1', 'JOKI-R2', 'TRF-J'] as $needle) {
            $this->assertStringContainsString($needle, $csv);
        }
        $this->assertStringNotContainsString('INV-PENDING', $csv);
        $this->assertStringNotContainsString('INV-OLD', $csv);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'finance', 'description' => 'ekspor laporan keuangan', 'causer_id' => $this->admin->id]);
    }

    public function test_report_is_restricted(): void
    {
        $joki = User::factory()->create();
        $joki->assignRole('Joki');

        $this->actingAs($joki)->get('/finance/report')->assertForbidden();
        $this->actingAs($joki)->get('/finance/report/export')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/finance/report')->assertForbidden();
        auth()->guard('web')->logout();
        $this->get('/finance/report')->assertRedirect('/login');
    }

    public function test_policy_pages_reflect_owner_decisions(): void
    {
        $this->get('/kebijakan-refund')->assertOk()->assertSee('100%')->assertSee('3 hari')->assertSee('2×24 jam')->assertSee('24 jam');
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('tidak meminta password');
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('terenkripsi');
        $this->get('/bantuan')->assertOk()->assertSee('6282122323232');
        $this->get('/')->assertOk()->assertSee(route('policy.refund'), false)->assertSee(route('policy.terms'), false);
    }

    public function test_sitemap_lists_only_public_pages(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')->getContent();

        $this->assertStringContainsString(url('/games/ML'), $xml);
        $this->assertStringContainsString(url('/kebijakan-refund'), $xml);
        $this->assertStringNotContainsString('/dashboard', $xml);
        $this->assertStringNotContainsString('/chat', $xml);
    }
}
