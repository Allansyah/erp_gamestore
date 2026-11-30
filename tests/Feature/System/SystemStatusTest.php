<?php

namespace Tests\Feature\System;

use App\Models\User;
use App\Services\System\BackupManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Status sistem (Owner/Admin) + backup database dari halaman dan CLI.
 */
class SystemStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private string $backupDir;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Joki', 'web');
        Role::findOrCreate('Administrator', 'web');
        Role::findOrCreate('Superuser', 'web');
        Permission::findOrCreate('read konfigurasi/status-sistem', 'web');
        Permission::findOrCreate('manage konfigurasi/status-sistem', 'web');

        foreach (['Administrator', 'Superuser'] as $role) {
            Role::findByName($role, 'web')->givePermissionTo([
                'read konfigurasi/status-sistem',
                'manage konfigurasi/status-sistem',
            ]);
        }

        $this->admin = User::factory()->create(['name' => 'Admin Sistem']);
        $this->admin->assignRole('Administrator');

        $this->backupDir = storage_path('app/testing-backups-'.Str::random(8));
        File::ensureDirectoryExists($this->backupDir);
        config(['backup.path' => $this->backupDir, 'backup.keep_days' => 14]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupDir);

        parent::tearDown();
    }

    private function fakeDumper(string $contents = "-- dump uji\n"): void
    {
        app()->instance(BackupManager::class, new BackupManager(function (string $path) use ($contents): void {
            file_put_contents($path, $contents);
        }));
    }

    public function test_owner_and_admin_can_open_status_page(): void
    {
        $owner = User::factory()->create(['name' => 'Owner']);
        $owner->assignRole('Superuser');

        foreach ([$this->admin, $owner] as $user) {
            $this->actingAs($user)->get(route('system.status'))
                ->assertOk()
                ->assertSee('Status Sistem')
                ->assertSee('Database')
                ->assertSee('Antrean & Email')
                ->assertSee('Penjadwal (Cron)')
                ->assertSee('Backup Database');
        }
    }

    public function test_joki_and_customer_cannot_open_status_page(): void
    {
        $joki = User::factory()->create();
        $joki->assignRole('Joki');
        $customer = User::factory()->create();
        $customer->assignRole('Customer');

        $this->actingAs($joki)->get(route('system.status'))->assertForbidden();
        $this->actingAs($customer)->get(route('system.status'))->assertForbidden();
    }

    public function test_status_page_reports_missing_scheduler_heartbeat(): void
    {
        File::delete(storage_path('framework/system-heartbeat'));

        $this->actingAs($this->admin)->get(route('system.status'))
            ->assertOk()
            ->assertSee('Belum pernah');
    }

    public function test_heartbeat_command_writes_the_scheduler_marker(): void
    {
        File::delete(storage_path('framework/system-heartbeat'));

        $this->artisan('system:heartbeat')->assertSuccessful();

        $this->assertFileExists(storage_path('framework/system-heartbeat'));
    }

    public function test_admin_can_create_backup_from_the_page(): void
    {
        $this->fakeDumper();

        $this->actingAs($this->admin)->post(route('system.backup'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $files = glob($this->backupDir.'/*.sql') ?: [];
        $this->assertCount(1, $files);
        $this->assertSame("-- dump uji\n", file_get_contents($files[0]));

        $this->actingAs($this->admin)->get(route('system.status'))
            ->assertOk()
            ->assertSee(basename($files[0]));
    }

    public function test_read_only_staff_cannot_trigger_backup(): void
    {
        Role::findOrCreate('Pembaca', 'web')->givePermissionTo('read konfigurasi/status-sistem');
        $reader = User::factory()->create();
        $reader->assignRole('Pembaca');

        $this->actingAs($reader)->get(route('system.status'))->assertOk();
        $this->actingAs($reader)->post(route('system.backup'))->assertForbidden();
        $this->assertSame([], glob($this->backupDir.'/*.sql') ?: []);
    }

    public function test_backup_command_creates_file_and_prunes_old_backups(): void
    {
        $old = $this->backupDir.'/mandor_lama.sql';
        file_put_contents($old, '-- lama');
        touch($old, now()->subDays(30)->timestamp);

        $this->fakeDumper();

        $this->artisan('system:backup')->assertSuccessful();

        $this->assertFileDoesNotExist($old);
        $this->assertCount(1, glob($this->backupDir.'/*.sql') ?: []);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'sistem', 'event' => 'backup']);
    }

    public function test_backup_command_fails_cleanly_when_dump_is_empty(): void
    {
        app()->instance(BackupManager::class, new BackupManager(function (): void {
            // Sengaja tidak menulis apa pun.
        }));

        $this->artisan('system:backup')->assertFailed();

        $this->assertSame([], glob($this->backupDir.'/*.sql') ?: []);
        $this->assertSame([], glob($this->backupDir.'/*.tmp') ?: []);
    }
}
