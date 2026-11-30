<?php

namespace Tests\Feature\Security;

use App\Models\AkunGame;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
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
        foreach (['Superuser', 'Joki', 'Customer'] as $r) {
            Role::findOrCreate($r, 'web');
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

    public function test_role_granted_by_staff_invite_is_logged_with_actor(): void
    {
        Notification::fake();

        $this->actingAs($this->owner)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/konfigurasi/user', ['name' => 'Penjoki', 'email' => 'joki.audit@example.test', 'role' => 'Joki'])
            ->assertRedirect(route('user.index'));

        $log = $this->logs('akses')->last();
        $this->assertSame('role diberikan', $log->description);
        $this->assertSame($this->owner->id, (int) $log->causer_id);
        $this->assertTrue(User::find($log->subject_id)->hasRole('Joki'));
    }

    public function test_role_access_grant_takes_effect_immediately_and_is_logged(): void
    {
        $perm = Permission::findOrCreate('read finance', 'web');
        $joki = User::factory()->create();
        $joki->assignRole('Joki');

        // Isi cache permission dulu (kondisi nyata), lalu beri akses lewat menu Role Access
        $this->actingAs($joki)->get('/finance/export')->assertForbidden();

        $role = Role::findByName('Joki');
        $changes = ['permissions' => [$perm->id]];
        $this->actingAs($this->owner->fresh());
        $preview = $this->postJson(route('akses-role.preview', $role), $changes)->assertOk()->json('preview');
        $this->put(route('akses-role.update', $role), $changes + ['preview' => $preview])->assertRedirect();

        $this->actingAs($joki->fresh())->get('/finance/export')->assertOk();
        $this->assertSame('Akses jabatan diperbarui', $this->logs('akses')->last()->description);
    }
}
