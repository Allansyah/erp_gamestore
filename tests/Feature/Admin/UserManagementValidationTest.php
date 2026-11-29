<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** AI-05: form tambah/ubah user admin wajib tervalidasi; password mengikuti aturan kekuatan per role. */
class UserManagementValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Role $adminRole;
    private Role $jokiRole;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['create konfigurasi/user', 'update konfigurasi/user'] as $p) {
            Permission::findOrCreate($p, 'web');
        }
        $this->adminRole = Role::findOrCreate('Administrator', 'web');
        $this->adminRole->givePermissionTo(['create konfigurasi/user', 'update konfigurasi/user']);
        $this->jokiRole = Role::findOrCreate('Joki', 'web');
        Role::findOrCreate('Superuser', 'web');
        $this->admin = User::factory()->create();
        $this->admin->assignRole('Administrator');
    }

    private function create(array $override = [])
    {
        return $this->actingAs($this->admin)->postJson('/konfigurasi/user', array_merge([
            'mode_form' => 'Tambah', 'nama' => 'Penjoki Baru', 'email' => 'joki.baru@test.com',
            'password' => 'rahasia123', 'userRole' => $this->jokiRole->id, 'toggle' => 'active',
        ], $override));
    }

    public function test_valid_joki_account_is_created_with_role(): void
    {
        $this->create()->assertJson(['success' => true]);
        $user = User::where('email', 'joki.baru@test.com')->first();
        $this->assertTrue($user->hasRole('Joki'));
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_invalid_inputs_are_rejected_and_nothing_is_created(): void
    {
        foreach ([
            ['email' => 'bukan-email'],
            ['nama' => ''],
            ['password' => '123'],
            ['password' => ''],
            ['userRole' => 99999],
            ['userRole' => null],
            ['phone' => 'abc'],
            ['username' => 'spasi tidak boleh'],
            ['mode_form' => 'Hapus'],
        ] as $bad) {
            $this->create($bad)->assertJson(['success' => false]);
        }
        $this->assertDatabaseMissing('users', ['email' => 'joki.baru@test.com']);
    }

    public function test_admin_role_requires_strong_password(): void
    {
        $this->create(['email' => 'admin2@test.com', 'userRole' => $this->adminRole->id, 'password' => 'biasa123'])
            ->assertJson(['success' => false]);
        $this->create(['email' => 'admin2@test.com', 'userRole' => $this->adminRole->id, 'password' => 'Mandor#Jawa-2026!'])
            ->assertJson(['success' => true]);
    }

    public function test_duplicate_email_rejected_but_update_keeps_own_email_and_password(): void
    {
        $this->create()->assertJson(['success' => true]);
        $this->create(['nama' => 'Lain'])->assertJson(['success' => false]);

        $user = User::where('email', 'joki.baru@test.com')->first();
        $this->actingAs($this->admin)->postJson('/konfigurasi/user', [
            'mode_form' => 'Ubah', 'id_user' => $user->id, 'nama' => 'Nama Diubah',
            'email' => 'joki.baru@test.com', 'toggle' => 'active',
        ])->assertJson(['success' => true]);

        $user->refresh();
        $this->assertSame('Nama Diubah', $user->name);
        $this->assertTrue(Hash::check('rahasia123', $user->password), 'Password tidak berubah bila dikosongkan saat ubah');
    }

    public function test_non_superuser_cannot_grant_superuser(): void
    {
        $this->create(['userRole' => Role::findByName('Superuser')->id, 'password' => 'Mandor#Jawa-2026!'])->assertForbidden();
    }
}
