<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Phase 0 — SEC-01/02/04, TK-05, AUTH-01 (sebagian).
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['Superuser', 'Administrator', 'Sales', 'Customer'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
        foreach (['read dashboard', 'read finance', 'read konfigurasi/user', 'update konfigurasi/user'] as $perm) {
            Permission::create(['name' => $perm, 'guard_name' => 'web']);
        }
    }

    private function userWithRole(?string $role): User
    {
        $user = User::factory()->create();
        if ($role) {
            $user->assignRole($role);
        }

        return $user;
    }

    /** Semua route ber-middleware `staff`, dengan parameter diisi 1. */
    private function staffRoutes(): array
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            if (in_array('staff', $route->gatherMiddleware(), true)) {
                $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
                $method = collect($route->methods())->first(fn ($m) => $m !== 'HEAD');
                $routes[] = [$method, '/' . ltrim($uri, '/')];
            }
        }

        return $routes;
    }

    public function test_admin_routes_are_covered_by_staff_middleware(): void
    {
        $uris = array_column($this->staffRoutes(), 1);

        foreach (['/dashboard', '/konfigurasi/user', '/konfigurasi/akses-role', '/finance/export', '/finance/detail/1', '/admin/ditusi/games', '/jual/my-account'] as $expected) {
            $this->assertContains($expected, $uris, "Route {$expected} harus dilindungi middleware staff");
        }
    }

    public function test_guest_is_redirected_to_login_on_every_admin_route(): void
    {
        foreach ($this->staffRoutes() as [$method, $uri]) {
            $response = $this->call($method, $uri);
            $this->assertTrue(
                $response->isRedirect(route('login')),
                "Guest {$method} {$uri} seharusnya diarahkan ke login, dapat {$response->getStatusCode()}"
            );
        }
    }

    public function test_customer_gets_403_on_every_admin_route(): void
    {
        $customer = $this->userWithRole('Customer');

        foreach ($this->staffRoutes() as [$method, $uri]) {
            $status = $this->actingAs($customer)->call($method, $uri)->getStatusCode();
            $this->assertSame(403, $status, "Customer {$method} {$uri} seharusnya 403, dapat {$status}");
        }
    }

    public function test_user_without_role_gets_403_on_admin_routes(): void
    {
        $user = $this->userWithRole(null);

        foreach ($this->staffRoutes() as [$method, $uri]) {
            $status = $this->actingAs($user)->call($method, $uri)->getStatusCode();
            $this->assertSame(403, $status, "User tanpa role {$method} {$uri} seharusnya 403, dapat {$status}");
        }
    }

    public function test_customer_cannot_escalate_own_role(): void
    {
        $customer = $this->userWithRole('Customer');
        $superRole = Role::findByName('Superuser');

        $this->actingAs($customer)->post('/konfigurasi/user', [
            'mode_form' => 'Ubah',
            'id_user' => $customer->id,
            'nama' => $customer->name,
            'email' => $customer->email,
            'userRole' => $superRole->id,
        ])->assertForbidden();

        $this->assertFalse($customer->fresh()->hasRole('Superuser'));
    }

    public function test_staff_without_permission_gets_403(): void
    {
        $sales = $this->userWithRole('Sales');

        $this->actingAs($sales)->get('/finance/export')->assertForbidden();
        $this->actingAs($sales)->get('/konfigurasi/user/1/edit')->assertForbidden();
        $this->actingAs($sales)->delete('/konfigurasi/user/1')->assertForbidden();
    }

    public function test_only_superuser_can_grant_superuser_role(): void
    {
        $admin = $this->userWithRole('Administrator');
        $admin->givePermissionTo('update konfigurasi/user');
        $target = $this->userWithRole('Customer');

        $this->actingAs($admin)->post('/konfigurasi/user', [
            'mode_form' => 'Ubah',
            'id_user' => $target->id,
            'nama' => $target->name,
            'email' => $target->email,
            'userRole' => Role::findByName('Superuser')->id,
        ])->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('Superuser'));
    }

    public function test_superuser_can_access_admin_pages(): void
    {
        $owner = $this->userWithRole('Superuser');

        $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->actingAs($owner)->get('/finance/export')->assertOk();
    }

    public function test_removed_test_routes_return_404(): void
    {
        $this->get('/clear-cache')->assertNotFound();
        $this->actingAs($this->userWithRole('Customer'))->get('/test-xendit')->assertNotFound();
    }

    public function test_login_redirects_by_role(): void
    {
        $staff = $this->userWithRole('Administrator');
        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        auth()->logout();

        $customer = $this->userWithRole('Customer');
        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('beranda', absolute: false));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        // Password benar pun ditolak saat terkunci
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
