<?php

namespace Tests\Feature\Security;

use App\Models\AkunGame;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 1 — SEC-06 (audit): perubahan role, harga, status & akses tercatat tanpa rahasia.
 */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Superuser', 'Sales', 'Customer'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
        $this->owner = User::factory()->create();
        $this->owner->assignRole('Superuser');
    }

    private function logs(string $name)
    {
        return DB::table('activity_log')->where('log_name', $name)->get();
    }

    public function test_price_and_status_changes_are_logged_without_credentials(): void
    {
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'G', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $akun = AkunGame::create(['game_id' => $gameId, 'judul' => 'A', 'harga_jual' => 1000, 'password' => 'RahasiaSekali']);

        $akun->update(['harga_jual' => 2000, 'password' => 'RahasiaBaru']);

        $logs = $this->logs('stok');
        $this->assertGreaterThanOrEqual(2, $logs->count());
        $this->assertStringContainsString('2000', $logs->last()->properties);
        $this->assertStringNotContainsString('Rahasia', $logs->pluck('properties')->implode(' '));
    }

    public function test_transaction_status_change_is_logged(): void
    {
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'G', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);
        $akunId = DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'A', 'created_at' => now(), 'updated_at' => now()]);
        $tx = Transaction::create(['akun_game_id' => $akunId, 'user_id' => $this->owner->id, 'transaction_id' => 'INV-1', 'amount' => 1, 'status' => 'pending']);

        $tx->update(['status' => 'expired']);

        $this->assertStringContainsString('expired', $this->logs('transaksi')->last()->properties);
    }

    public function test_role_change_is_logged_with_actor(): void
    {
        $target = User::factory()->create();
        $target->assignRole('Customer');

        $this->actingAs($this->owner)->post('/konfigurasi/user', [
            'mode_form' => 'Ubah', 'id_user' => $target->id, 'nama' => $target->name,
            'email' => $target->email, 'toggle' => 'active', 'userRole' => Role::findByName('Sales')->id,
        ])->assertOk();

        $log = $this->logs('akses')->last();
        $this->assertSame('role diubah', $log->description);
        $this->assertSame($this->owner->id, (int) $log->causer_id);
        $this->assertTrue($target->fresh()->hasRole('Sales'));
    }

    public function test_role_access_grant_takes_effect_immediately_and_is_logged(): void
    {
        $perm = Permission::create(['name' => 'read finance', 'guard_name' => 'web']);
        $sales = User::factory()->create();
        $sales->assignRole('Sales');

        // Isi cache permission dulu (kondisi nyata), lalu beri akses lewat menu Role Access
        $this->actingAs($sales)->get('/finance/export')->assertForbidden();

        $this->actingAs($this->owner)->post('/konfigurasi/akses-role', [
            'id_role' => Role::findByName('Sales')->id, 'permit' => $perm->id,
        ])->assertOk();

        $this->actingAs($sales->fresh())->get('/finance/export')->assertOk();
        $this->assertSame('permission diberikan ke role', $this->logs('akses')->last()->description);
    }
}
