<?php

namespace Tests\Feature\Release;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pemasangan server baru: struktur akses dari database/data/access.json + satu owner, tanpa data palsu. */
class StoreInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_installs_access_structure_and_single_owner(): void
    {
        $this->artisan('store:install', ['--email' => 'Owner@Toko.test', '--name' => 'Pemilik'])
            ->expectsOutputToContain('Akun owner (Superuser) dibuat: owner@toko.test')
            ->assertSuccessful();

        $owner = User::where('email', 'owner@toko.test')->firstOrFail();
        $this->assertTrue($owner->hasRole('Superuser'));
        $this->assertTrue($owner->hasPermissionTo('update store-settings'));
        $this->assertFalse(\Spatie\Permission\Models\Role::findByName('Administrator')->hasPermissionTo('update store-settings'));
        $this->assertDatabaseHas('navigations', ['url' => 'konfigurasi/pengaturan-toko']);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertSame(1, User::count());
        $this->assertTrue(\Spatie\Permission\Models\Role::findByName('Administrator')->hasPermissionTo('read cx/chat'));
        $this->assertTrue(\Spatie\Permission\Models\Role::findByName('Joki')->hasPermissionTo('read joki/orders'));
        $this->assertFalse(\Spatie\Permission\Models\Role::findByName('Joki')->hasPermissionTo('read finance'));
        $this->assertSame(0, DB::table('akun_game')->count());
        $this->assertSame(1, DB::table('navigations')->where('url', 'cx/chat')->count(), 'Menu tidak boleh dobel');
    }

    public function test_refuses_when_users_exist_or_email_invalid(): void
    {
        $this->artisan('store:install', ['--email' => 'bukan-email'])->assertFailed();
        $this->assertSame(0, User::count());

        User::factory()->create();
        $this->artisan('store:install', ['--email' => 'owner@toko.test'])->assertFailed();
        $this->assertDatabaseMissing('users', ['email' => 'owner@toko.test']);
    }

    public function test_dummy_seeder_is_blocked_in_production(): void
    {
        $this->app['env'] = 'production';
        try {
            (new \Database\Seeders\DatabaseSeeder())->run();
            $this->fail('Seeder data palsu seharusnya diblokir di production');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('diblokir di production', $e->getMessage());
        }
        $this->assertSame(0, DB::table('akun_game')->count());
        $this->assertSame(0, User::count());
    }
}
