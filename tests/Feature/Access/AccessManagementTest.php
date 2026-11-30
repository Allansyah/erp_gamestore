<?php

namespace Tests\Feature\Access;

use App\Models\Navigation;
use App\Models\User;
use App\Support\AccessCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'role.index', 'permissions.index', 'menu.index', 'akses-role.index',
        'user.index', 'settings.edit', 'activity-log.index',
    ];

    public function test_owner_and_admin_open_all_configuration_pages_with_explicit_full_permissions(): void
    {
        $permissionNames = Permission::where('guard_name', 'web')->orderBy('name')->pluck('name')->all();
        foreach (AccessCatalog::FULL_ACCESS_ROLES as $role) {
            $this->assertSame($permissionNames, Role::findByName($role)->permissions()->orderBy('name')->pluck('name')->all());

            $this->actingAs($this->staff($role));
            foreach (self::PAGES as $page) {
                $this->get(route($page))->assertOk();
            }
        }

        $this->assertFalse(auth()->user()->can('read non-existent-access-test'));
        $new = Permission::findOrCreate('read integration/diagnostics', 'web');
        foreach (AccessCatalog::FULL_ACCESS_ROLES as $role) {
            $this->assertTrue(Role::findByName($role)->hasPermissionTo($new));
        }
    }

    public function test_joki_and_customer_cannot_open_any_configuration_page(): void
    {
        foreach (['Joki', 'Customer'] as $role) {
            $user = $this->staff($role);
            $user->givePermissionTo(AccessCatalog::names()->filter(fn ($name) => str_contains($name, 'konfigurasi'))->all());

            $this->actingAs($user);
            foreach (self::PAGES as $page) {
                $this->get(route($page))->assertForbidden();
            }
        }
    }

    public function test_admin_account_fences_are_enforced_by_the_server_and_rendered_as_disabled_controls(): void
    {
        Notification::fake();
        $owner = $this->staff('Superuser', ['two_factor_confirmed_at' => now()]);
        $admin = $this->staff('Administrator');
        $worker = $this->staff('Joki');

        $this->asConfirmed($admin);
        $this->patchJson(route('user.status', $owner), ['is_active' => false])->assertForbidden();
        $this->patchJson(route('user.role', $owner), ['role' => 'Administrator'])->assertForbidden();
        $this->postJson(route('user.reset-two-factor', $owner))->assertForbidden();
        $this->postJson(route('user.reset-password', $owner))->assertForbidden();
        $this->deleteJson(route('user.destroy', $owner))->assertForbidden();
        $this->patchJson(route('user.role', $worker), ['role' => 'superuser'])->assertForbidden();
        $this->patchJson(route('user.role', $admin), ['role' => 'Joki'])->assertForbidden();
        $this->patchJson(route('user.status', $admin), ['is_active' => false])->assertForbidden();

        $response = $this->get(route('user.index'))->assertOk();
        $this->assertMatchesRegularExpression('/title="Hanya Owner yang dapat mengubah akun Owner"[^>]*>\s*<button[^>]*disabled[^>]*><i[^>]*fa-lock/', $response->getContent());
        $response->assertSee('Anda tidak dapat mengubah akun sendiri')->assertSee('Password diatur');
        $this->assertTrue($owner->fresh()->isActive());
        $this->assertTrue($owner->fresh()->hasRole('Superuser'));
        $this->assertNotNull($owner->fresh()->two_factor_confirmed_at);
        Notification::assertNothingSent();
    }

    public function test_owner_can_promote_and_demote_another_owner_but_cannot_change_self(): void
    {
        $owner = $this->staff('Superuser');
        $worker = $this->staff('Joki');

        $this->asConfirmed($owner);
        $this->patch(route('user.role', $worker), ['role' => 'Superuser'])->assertSessionHas('success');
        $this->assertTrue($worker->fresh()->hasRole('Superuser'));
        $this->patch(route('user.role', $worker), ['role' => 'Administrator'])->assertSessionHas('success');
        $this->assertTrue($worker->fresh()->hasRole('Administrator'));
        $this->patchJson(route('user.role', $owner), ['role' => 'Administrator'])->assertForbidden();
        $this->patchJson(route('user.status', $owner), ['is_active' => false])->assertForbidden();
        $this->deleteJson(route('user.destroy', $owner))->assertForbidden();
        $this->assertSame(1, User::role('Superuser')->active()->count());
    }

    public function test_full_access_roles_and_activity_log_are_protected(): void
    {
        $log = activity('akses')->log('Catatan uji');
        foreach (AccessCatalog::FULL_ACCESS_ROLES as $name) {
            $this->asConfirmed($this->staff($name));
            foreach (AccessCatalog::FULL_ACCESS_ROLES as $target) {
                $role = Role::findByName($target);
                $this->deleteJson(route('role.destroy', $role))->assertForbidden();
                $this->patchJson(route('role.update', $role), ['name' => 'Operasional'])->assertForbidden();
                $this->postJson(route('akses-role.preview', $role), ['permissions' => []])->assertForbidden();
                $this->putJson(route('akses-role.update', $role), ['permissions' => []])->assertForbidden();
                $this->get(route('akses-role.index', ['role' => $role->id]))->assertOk()
                    ->assertSeeText('Akses penuh dilindungi')->assertSee('checked disabled', false);
            }
            $this->deleteJson(route('activity-log.index'))->assertMethodNotAllowed();
            $this->deleteJson(route('activity-log.index').'/'.$log->id)->assertNotFound();
            $this->assertFalse(auth()->user()->can('delete konfigurasi/activity-log'));
        }

        $this->assertModelExists($log);
    }

    public function test_catalog_covers_installed_permissions_and_migration_recreates_legacy_permissions_without_relations(): void
    {
        $migration = require database_path('migrations/2026_12_01_140002_update_staff_access_and_remove_erp_permissions.php');
        $entries = ['read master', 'read purchasing', 'read master/produk', 'delete master/customers', 'restore master/warehouse', 'archive purchasing/invoice'];
        $this->assertSame([], Permission::whereNotIn('name', AccessCatalog::names())->pluck('name')->all());

        $this->actingAs($this->staff('Superuser'));
        foreach (['/master/produk', '/master/kategori-produk', '/produk/list'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->assertFalse(Route::has('produk.index'));
        $this->assertFalse(Route::has('kategori-produk.index'));

        foreach ($entries as $name) {
            $permission = Permission::findOrCreate($name, 'web');
            $this->assertTrue($permission->roles()->exists(), $name);
        }
        $migration->up();
        foreach ($entries as $name) {
            $this->assertDatabaseMissing('permissions', ['name' => $name]);
        }

        $migration->down();
        foreach ($entries as $name) {
            $permission = Permission::findByName($name);
            $this->assertFalse($permission->roles()->exists(), $name);
            $this->assertFalse($permission->users()->exists(), $name);
        }
    }

    public function test_matrix_preview_and_save_revoke_dependent_actions_and_record_the_changes(): void
    {
        $role = Role::findOrCreate('Operasional', 'web');
        $stock = ['read jual/my-account', 'update jual/my-account'];
        $role->givePermissionTo($stock);
        $dashboard = Permission::findByName('read dashboard')->id;
        $updateStock = Permission::findByName($stock[1])->id;
        $payload = ['permissions' => [$dashboard, $updateStock]];
        $admin = $this->staff('Administrator');

        $this->asConfirmed($admin);
        $preview = $this->postJson(route('akses-role.preview', $role), $payload)->assertOk()
            ->assertJsonPath('granted.0.module', 'Dasbor')
            ->assertJsonPath('revoked.0.module', 'Stok Akun')
            ->assertJsonPath('automatic.0.name', 'update jual/my-account')
            ->assertJsonCount(2, 'revoked');
        $this->assertEqualsCanonicalizing($stock, $role->fresh()->permissions->pluck('name')->all());

        $token = $preview->json('preview');
        $this->putJson(route('akses-role.update', $role), ['permissions' => [$dashboard, 9999999], 'preview' => $token])
            ->assertUnprocessable()->assertJsonValidationErrors('permissions.1');
        $this->assertEqualsCanonicalizing($stock, $role->fresh()->permissions->pluck('name')->all());

        $this->put(route('akses-role.update', $role), $payload + ['preview' => $token])
            ->assertRedirect(route('akses-role.index', ['role' => $role->id]))->assertSessionHas('success');
        $this->assertSame(['read dashboard'], $role->fresh()->permissions->pluck('name')->all());
        $log = Activity::where('description', 'Akses jabatan diperbarui')->sole();
        $this->assertSame($admin->id, $log->causer_id);
        $this->assertSame(['read dashboard'], $log->properties->get('granted'));
        $this->assertEqualsCanonicalizing($stock, $log->properties->get('revoked'));

        $this->put(route('akses-role.update', $role), $payload + ['preview' => $token])->assertSessionHas('error');
        $this->assertSame(1, Activity::where('description', 'Akses jabatan diperbarui')->count());
    }

    public function test_catalog_sync_repairs_missing_permissions_and_manual_permissions_are_validated(): void
    {
        $this->asConfirmed($this->staff('Administrator'));
        Permission::findByName('create game/master-server')->delete();
        $this->post(route('permissions.sync'))->assertSessionHas('success', fn ($message) => str_contains($message, '1 izin baru'));
        $this->post(route('permissions.sync'))->assertSessionHas('success', fn ($message) => str_contains($message, '0 izin baru'));
        $this->postJson(route('permissions.store'), ['action' => 'view', 'path' => 'My/Path'])
            ->assertUnprocessable()->assertJsonValidationErrors(['action', 'path']);
        $this->postJson(route('permissions.store'), ['action' => 'read', 'path' => 'master/produk'])
            ->assertUnprocessable()->assertJsonValidationErrors('path');

        $manual = ['action' => 'read', 'path' => 'laporan/khusus-2'];
        $this->post(route('permissions.store'), $manual)->assertSessionHas('success');
        $this->postJson(route('permissions.store'), $manual)->assertUnprocessable()->assertJsonValidationErrors('path');
        foreach (AccessCatalog::FULL_ACCESS_ROLES as $role) {
            $this->assertTrue(Role::findByName($role)->hasPermissionTo('read laporan/khusus-2'));
            $this->assertTrue(Role::findByName($role)->hasPermissionTo('create game/master-server'));
        }

        $this->deleteJson(route('permissions.destroy', Permission::findByName('create game/master-server')))->assertForbidden();
        $permission = Permission::findByName('read laporan/khusus-2');
        $menu = Navigation::create(['name' => 'Khusus', 'url' => 'laporan/khusus-2']);
        $this->deleteJson(route('permissions.destroy', $permission))->assertForbidden();
        $menu->delete();
        $this->delete(route('permissions.destroy', $permission))->assertSessionHas('success');
        $this->assertModelMissing($permission);
    }

    public function test_menu_moves_between_groups_and_cyclic_updates_are_atomic(): void
    {
        $first = Navigation::create(['name' => 'Keuangan', 'url' => 'finance', 'sort' => 1]);
        $second = Navigation::create(['name' => 'Permainan', 'url' => 'game', 'sort' => 2]);
        $child = Navigation::create(['name' => 'Server', 'url' => 'game/master-server', 'main_menu' => $first->id]);
        $this->asConfirmed($this->staff('Administrator'));
        $this->get(route('menu.index'))->assertOk()->assertSeeText('Pratinjau sidebar');

        $this->postJson(route('menu.reorder'), ['items' => [
            ['id' => $child->id, 'main_menu' => $second->id, 'sort' => 4],
            ['id' => $first->id, 'main_menu' => null, 'sort' => 3],
        ]])->assertOk();
        $this->assertEquals($second->id, $child->fresh()->main_menu);
        $this->assertSame(4, $child->fresh()->sort);

        $this->postJson(route('menu.reorder'), ['items' => [
            ['id' => $child->id, 'main_menu' => $second->id, 'sort' => 9],
            ['id' => $second->id, 'main_menu' => $child->id, 'sort' => 5],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson(route('menu.reorder'), ['items' => [
            ['id' => $child->id, 'main_menu' => 999999, 'sort' => 9],
        ]])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(4, $child->fresh()->sort);
        $this->assertNull($second->fresh()->main_menu);

        $this->patch(route('menu.update', $child), [
            'name' => 'Dasbor tersembunyi', 'route_name' => 'dashboard', 'icon' => 'fas fa-home',
            'main_menu' => $second->id, 'sort' => 4, 'is_hidden' => 1, 'required_permission' => 'read dashboard',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('navigations', [
            'id' => $child->id, 'url' => 'dashboard', 'required_permission' => 'read dashboard', 'is_hidden' => true,
        ]);
    }

    public function test_sidebar_preview_uses_required_permissions_and_role_copy_can_be_assigned(): void
    {
        $role = Role::findOrCreate('Tinjau Dasbor', 'web')->givePermissionTo('read dashboard');
        Navigation::create([
            'name' => 'Dasbor internal', 'url' => 'dashboard', 'required_permission' => 'read finance',
        ]);
        $this->asConfirmed($this->staff('Administrator'));
        $preview = route('menu.index', ['role' => $role->id]);
        $this->get($preview)->assertOk()->assertViewHas('preview', fn ($menus) => ! $menus->pluck('name')->contains('Dasbor internal'));
        $role->givePermissionTo('read finance');
        $this->get($preview)->assertOk()->assertViewHas('preview', fn ($menus) => $menus->pluck('name')->contains('Dasbor internal'));

        $this->post(route('role.store'), [
            'name' => 'Penyelia', 'description' => 'Mengawasi operasional', 'copy_from' => $role->id,
        ])->assertSessionHas('success');
        $copy = Role::findByName('Penyelia');
        $this->assertSame('Mengawasi operasional', $copy->description);
        $this->assertTrue($copy->hasPermissionTo('read finance'));
        $worker = $this->staff('Joki');
        $this->patch(route('user.role', $worker), ['role' => $copy->name])->assertSessionHas('success');
        $this->deleteJson(route('role.destroy', $copy))->assertForbidden();
        $this->get(route('user.index', ['role' => $copy->name, 'status' => 'active']))->assertOk()->assertSee($worker->email);
    }

    private function staff(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole(Role::findOrCreate($role, 'web'));
    }

    private function asConfirmed(User $user): void
    {
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }
}
