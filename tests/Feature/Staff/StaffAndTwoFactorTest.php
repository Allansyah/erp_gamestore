<?php

namespace Tests\Feature\Staff;

use App\Models\JokiOrder;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StaffAndTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['store.staff_2fa_required' => true]);
        View::addLocation(__DIR__.'/views');
    }

    public function test_migration_removes_retired_roles_and_disables_only_accounts_with_no_other_role(): void
    {
        $manager = Role::create(['name' => 'Manager', 'guard_name' => 'web']);
        $sales = Role::create(['name' => 'Sales', 'guard_name' => 'web']);
        $manager->givePermissionTo(Permission::findOrCreate('read dashboard', 'web'));

        $old = User::factory()->create(['remember_token' => Str::random(60)])->assignRole([$manager, $sales]);
        $joki = $this->user('Joki')->assignRole($manager);
        $customer = $this->user('Customer')->assignRole($sales);
        $originalToken = $old->remember_token;
        $this->makeSession($old, 'legacy-session');
        $menu = DB::table('navigations')->insertGetId(['url' => 'konfigurasi/role', 'name' => 'Roles']);
        DB::table('navigations')->insert(['url' => 'konfigurasi/user', 'name' => 'Users']);

        Log::spy();
        $migration = require database_path('migrations/2026_12_01_110002_simplify_staff_roles_and_navigation.php');
        $migration->up();

        $this->assertDatabaseMissing('roles', ['id' => $manager->id]);
        $this->assertDatabaseMissing('roles', ['id' => $sales->id]);
        $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $manager->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'legacy-session']);
        $this->assertDatabaseHas('navigations', ['id' => $menu, 'is_hidden' => true]);
        $this->assertFalse(getMenus()->contains('id', $menu));
        $this->assertDatabaseHas('navigations', ['url' => 'konfigurasi/user', 'name' => 'Kelola Staf']);
        $this->assertFalse($old->fresh()->is_active);
        $this->assertNotSame($originalToken, $old->fresh()->remember_token);
        $this->assertSame([], $old->fresh()->getRoleNames()->all());
        $this->assertSame(['Joki'], $joki->fresh()->getRoleNames()->all());
        $this->assertSame(['Customer'], $customer->fresh()->getRoleNames()->all());
        $this->assertTrue($joki->fresh()->isActive());
        $this->assertTrue($customer->fresh()->isActive());
        Log::shouldHaveReceived('info')->with('Peran Manager dan Sales dihapus', [
            'users_detached' => 3, 'users_disabled' => 1,
        ])->once();

        $migration->down();
        $this->assertDatabaseHas('roles', ['name' => 'Manager']);
        $this->assertDatabaseHas('roles', ['name' => 'Sales']);
        $this->assertDatabaseHas('navigations', ['id' => $menu, 'is_hidden' => false]);
        $this->assertSame([], $old->fresh()->getRoleNames()->all());
    }

    public function test_technical_routes_require_an_explicit_grant_even_for_owner(): void
    {
        $owner = $this->user('Superuser');
        $admin = $this->user('Administrator');
        $developerAbility = Permission::findByName('manage developer-tools');
        $this->assertDatabaseMissing('role_has_permissions', ['permission_id' => $developerAbility->id]);

        $this->assertFalse($owner->can('manage developer-tools'));
        foreach (['role', 'permissions', 'menu', 'akses-role'] as $page) {
            $this->actingAs($owner)->get("/konfigurasi/{$page}")->assertForbidden();
            $this->assertDatabaseMissing('navigations', ['url' => "konfigurasi/{$page}"]);
        }
        $this->get('/konfigurasi/permissions/999999')->assertForbidden();
        $this->post('/role/store')->assertForbidden();

        $this->artisan('dev:grant-tools', ['email' => $admin->email])->assertSuccessful();
        $this->assertTrue($admin->fresh()->can('manage developer-tools'));
        foreach (['role', 'permissions', 'menu', 'akses-role'] as $page) {
            $this->actingAs($admin->fresh())->get("/konfigurasi/{$page}")->assertOk();
        }
        $this->post('/konfigurasi/akses-role', ['id_role' => $admin->roles->first()->id, 'permit' => $developerAbility->id])
            ->assertForbidden();
        $this->get(route('user.index'))->assertForbidden();

        $this->artisan('dev:grant-tools', ['email' => $owner->email])->assertSuccessful();
        $this->actingAs($owner->fresh())->get('/konfigurasi/role')->assertOk();
        $this->delete(route('role.destroy', Role::findByName('Superuser')))->assertForbidden();
    }

    public function test_only_owner_can_manage_staff_and_role_labels_are_used(): void
    {
        $owner = $this->user('Superuser');
        $admin = $this->user('Administrator');
        $customer = $this->user('Customer');
        $worker = $this->user('Joki', ['last_login_at' => now()->setTime(12, 34)]);

        $admin->givePermissionTo(Permission::findOrCreate('create konfigurasi/user', 'web'));
        $this->actingAs($admin)->get(route('user.index'))->assertForbidden();
        $this->post(route('user.store'), [])->assertForbidden();
        $this->patch(route('user.status', $worker), ['is_active' => false])->assertForbidden();

        $this->actingAs($owner)->get(route('user.index'))->assertOk()
            ->assertSee('Kelola Staf')->assertSee('>Owner<', false)->assertSee('>Admin<', false)
            ->assertSee('12:34')->assertDontSee($customer->email);
        $this->assertSame('Owner', User::roleLabel('Superuser'));
        $this->assertSame('Admin', User::roleLabel('Administrator'));
        $this->assertSame('Joki', User::roleLabel('Joki'));

        $this->get(route('user.confirm'))->assertRedirect(route('password.confirm'));
        $this->post(route('password.confirm'), ['password' => 'password'])->assertRedirect(route('user.confirm'));
        $this->get(route('user.confirm'))->assertRedirect(route('user.index'));
        $this->get(route('user.index'))->assertSee('Tambah Staf');
    }

    public function test_inviting_and_resending_uses_the_password_broker_and_requires_confirmation(): void
    {
        Notification::fake();
        $owner = $this->user('Superuser');
        $data = ['name' => 'Joki Baru', 'email' => 'joki.new@example.test', 'role' => 'Joki'];

        $this->actingAs($owner)->postJson(route('user.store'), $data)->assertStatus(423);
        Notification::assertNothingSent();
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('user.store'), $data)->assertRedirect(route('user.index'));

        $worker = User::where('email', $data['email'])->firstOrFail();
        $this->assertNull($worker->getRawOriginal('password'));
        $this->assertTrue($worker->hasRole('Joki'));
        Notification::assertSentTo($worker, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $worker->email]);

        $this->travel(2)->minutes();
        $this->post(route('user.reset-password', $worker))->assertRedirect(route('user.index'));
        Notification::assertSentToTimes($worker, ResetPassword::class, 2);
    }

    public function test_deactivation_revokes_sessions_blocks_login_and_shows_assigned_orders(): void
    {
        $owner = $this->user('Superuser');
        $oldToken = Str::random(60);
        $worker = $this->user('Joki', ['remember_token' => $oldToken]);
        $this->makeSession($worker, 'worker-session');
        $this->makeSession($owner, 'owner-session');
        $order = $this->order($worker, 'in_progress');
        $completed = $this->order($worker, 'completed');

        $this->actingAs($owner)->patchJson(route('user.status', $worker), ['is_active' => false])->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->patch(route('user.status', $worker), ['is_active' => false])
            ->assertRedirect(route('user.index'))->assertSessionHas('staff_orders.count', 1);

        $this->assertFalse($worker->fresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'worker-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'owner-session']);
        $this->assertNotSame($oldToken, $worker->fresh()->remember_token);
        $this->assertSame($worker->id, $order->fresh()->assigned_user_id);
        $this->get(route('user.index'))->assertSee('Buka daftar order untuk mengalihkan tugas');
        $this->get(route('admin.joki-orders.index', ['assignee' => $worker->id, 'status' => 'active']))
            ->assertOk()->assertSee($order->order_number)->assertDontSee($completed->order_number);

        $this->newBrowser();
        $recaller = Auth::guard('web')->getRecallerName();
        $this->withCookie($recaller, $worker->id.'|'.$oldToken.'|'.$worker->password)->get('/joki/orders')
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->defaultCookies = [];
        $this->login($worker)->assertSessionHasErrors(['email' => User::INACTIVE_MESSAGE]);
        $name = Auth::guard('web')->getName();
        Auth::forgetGuards();
        $this->withSession([$name => $worker->id])->get('/dashboard')->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => User::INACTIVE_MESSAGE]);
        $this->assertGuest();

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->patch(route('user.status', $worker), ['is_active' => true])->assertRedirect(route('user.index'));
        $this->assertTrue($worker->fresh()->isActive());

        $this->newBrowser();
        $this->withSession([$name => $worker->id])->get('/joki/orders')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->login($worker)->assertRedirect(route('admin.joki-orders.index', absolute: false));
        $this->assertAuthenticatedAs($worker);
    }

    public function test_owner_cannot_disable_self_or_remove_the_last_active_owner(): void
    {
        $owner = $this->user('Superuser');
        $other = $this->user('Superuser');
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->patch(route('user.status', $other), ['is_active' => false])->assertRedirect(route('user.index'));
        $this->assertFalse($other->fresh()->isActive());

        $this->patchJson(route('user.status', $owner), ['is_active' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertTrue($owner->fresh()->isActive());
    }

    public function test_owner_and_admin_must_set_up_two_factor_before_accessing_authenticated_pages(): void
    {
        foreach (['Superuser', 'Administrator'] as $role) {
            $user = $this->user($role);
            $this->login($user)->assertRedirect(route('two-factor.setup'))->assertSessionHas('login.id', $user->id);
            $this->assertGuest();
            $this->assertNull($user->fresh()->last_login_at);
            $this->get(route('dashboard'))->assertRedirect(route('login'));
            $this->get(route('profile.edit'))->assertRedirect(route('login'));
            $view = $this->get(route('two-factor.setup'))->assertOk()->assertViewIs('auth.two-factor-setup');
            $this->assertStringStartsWith('otpauth://totp/', $view->viewData('otpauthUri'));
            $this->assertMatchesRegularExpression('/^[A-Z2-7]{4}( [A-Z2-7]{4}){7}$/', $view->viewData('secret'));
            $this->post(route('logout'))->assertRedirect('/');
            $this->get(route('two-factor.setup'))->assertRedirect(route('login'));
            $this->newBrowser();
        }
    }

    public function test_setup_encrypts_secret_and_recovery_hashes_and_password_login_then_challenges(): void
    {
        $owner = $this->user('Superuser');
        $this->get(route('user.index'))->assertRedirect(route('login'));
        $this->login($owner, remember: true)->assertRedirect(route('two-factor.setup'))
            ->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $setup = $this->get(route('two-factor.setup'))->assertOk();
        $secret = str_replace(' ', '', $setup->viewData('secret'));
        $this->assertNotSame($secret, session('login.secret'));

        $codes = $this->post(route('two-factor.enable'), ['code' => $this->totp()->getCurrentOtp($secret)])
            ->assertOk()->assertViewIs('auth.two-factor-recovery-codes')
            ->assertViewHas('continueUrl', route('user.index'))
            ->assertSessionHas('2fa_passed', $owner->id)
            ->assertSessionMissing('login')->viewData('recoveryCodes');

        $owner->refresh();
        $this->assertAuthenticatedAs($owner);
        $this->assertNotNull($owner->last_login_at);
        $this->assertNotNull($owner->two_factor_confirmed_at);
        $this->assertSame($secret, $owner->two_factor_secret);
        $this->assertNotSame($secret, $owner->getRawOriginal('two_factor_secret'));
        $this->assertArrayNotHasKey('two_factor_secret', $owner->toArray());
        $this->assertCount(8, array_unique($codes));
        foreach ($codes as $i => $code) {
            $hash = $owner->two_factor_recovery_codes[$i];
            $this->assertTrue(Hash::driver('bcrypt')->check($code, $hash));
            $this->assertStringNotContainsString($hash, $owner->getRawOriginal('two_factor_recovery_codes'));
            $this->assertStringNotContainsString($code, $owner->getRawOriginal('two_factor_recovery_codes'));
        }
        $this->assertDatabaseHas('activity_log', ['description' => '2FA diaktifkan', 'subject_id' => $owner->id]);
        $this->get(route('user.index'))->assertOk()->assertDontSee($codes[0]);

        $this->post(route('logout'));
        $this->newBrowser();
        $this->login($owner)->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->get(route('two-factor.challenge'))->assertOk()->assertViewIs('auth.two-factor-challenge');
        $this->post(route('two-factor.verify'), ['code' => $this->totp()->getCurrentOtp($secret)])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_recaller_still_requires_a_challenge_and_remember_is_restored_after_verification(): void
    {
        $owner = $this->enrolledOwner();
        $guard = Auth::guard('web');
        $cookieName = $guard->getRecallerName();

        $this->login($owner, remember: true)->assertRedirect(route('two-factor.challenge'))->assertCookieMissing($cookieName);
        $recaller = $this->post(route('two-factor.verify'), ['code' => $this->totp()->getCurrentOtp($owner->two_factor_secret)])
            ->assertCookie($cookieName)->getCookie($cookieName)->getValue();

        $this->newBrowser();
        $this->withCookie($cookieName, $recaller)->get(route('user.index'))->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHas('login.remember', true)->assertSessionMissing('2fa_passed');
        $this->assertGuest();

        // The browser removed the recaller when the middleware suspended the login.
        $this->defaultCookies = [];
        Auth::forgetGuards();
        $this->post(route('two-factor.verify'), ['code' => $this->totp()->getCurrentOtp($owner->two_factor_secret)])
            ->assertRedirect(route('user.index'))->assertCookie($cookieName);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_preexisting_authenticated_session_without_2fa_is_suspended(): void
    {
        $owner = $this->enrolledOwner();
        $key = Auth::guard('web')->getName();

        $this->withSession([$key => $owner->id])->get(route('profile.edit'))
            ->assertRedirect(route('two-factor.challenge'))->assertSessionMissing($key);
        $this->assertGuest();
    }

    public function test_google_staff_must_complete_two_factor_and_inactive_staff_are_rejected(): void
    {
        $admin = $this->user('Administrator', ['google_id' => 'google-test', 'password' => null]);
        $this->google($admin);
        $this->get(route('google.callback'))->assertRedirect(route('two-factor.setup'));
        $this->assertGuest();

        $this->newBrowser();
        $admin->forceFill(['is_active' => false])->save();
        $this->google($admin);
        $this->get(route('google.callback'))->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => User::INACTIVE_MESSAGE]);
        $this->assertGuest();
    }

    public function test_verification_rejects_wrong_codes_and_throttles_sixth_attempt_per_user(): void
    {
        $owner = $this->enrolledOwner();
        $correct = $this->totp()->getCurrentOtp($owner->two_factor_secret);
        $invalid = '000000';
        while ($this->totp()->verifyKey($owner->two_factor_secret, $invalid, 1)) {
            $invalid = str_pad((string) ((int) $invalid + 1), 6, '0', STR_PAD_LEFT);
        }

        $this->login($owner)->assertRedirect(route('two-factor.challenge'));
        for ($i = 0; $i < 5; $i++) {
            $this->from(route('two-factor.challenge'))->post(route('two-factor.verify'), ['code' => $invalid])
                ->assertSessionHasErrors(['code' => 'Kode autentikator tidak valid.'])
                ->assertSessionMissing('_old_input.code');
        }

        $this->newBrowser();
        $this->login($owner)->assertRedirect(route('two-factor.challenge'));
        $this->postJson(route('two-factor.verify'), ['code' => $correct])->assertTooManyRequests();
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->postJson(route('two-factor.verify'), ['code' => $this->totp()->getCurrentOtp($owner->two_factor_secret)])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_recovery_code_is_consumed_once_and_reports_the_remaining_count(): void
    {
        $code = Str::lower(Str::random(16));
        $owner = $this->enrolledOwner([$code, Str::random(16)]);
        $this->login($owner);
        $this->post(route('two-factor.verify'), ['recovery_code' => $code])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('two_factor_notice', 'Kode pemulihan dipakai. Sisa kode pemulihan: 1.');
        $this->assertCount(1, $owner->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('activity_log', ['description' => 'Kode pemulihan 2FA digunakan', 'subject_id' => $owner->id]);
        $this->get(route('dashboard'))->assertSee('Sisa kode pemulihan: 1.');

        $this->post(route('logout'));
        $this->newBrowser();
        $this->login($owner);
        $this->from(route('two-factor.challenge'))->post(route('two-factor.verify'), ['recovery_code' => $code])
            ->assertSessionHasErrors('recovery_code')->assertSessionMissing('_old_input.recovery_code');
        $this->assertGuest();
    }

    public function test_owner_and_cli_can_reset_two_factor_and_revoke_an_in_flight_challenge(): void
    {
        $owner = $this->user('Superuser');
        $admin = $this->enrolledOwner([Str::random(16)], 'Administrator');
        $adminSecret = $admin->two_factor_secret;
        $this->makeSession($admin, 'admin-session');
        $this->login($admin)->assertRedirect(route('two-factor.challenge'));
        $pending = session('login');
        $this->newBrowser();

        $this->actingAs($owner)->postJson(route('user.reset-two-factor', $admin))->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('user.reset-two-factor', $admin))->assertRedirect(route('user.index'));
        $this->assertDatabaseMissing('sessions', ['id' => 'admin-session']);
        $this->assertNull($admin->fresh()->two_factor_secret);
        $this->assertNull($admin->fresh()->two_factor_recovery_codes);
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('activity_log', [
            'description' => '2FA dinonaktifkan melalui reset', 'subject_id' => $admin->id, 'causer_id' => $owner->id,
        ]);

        $this->newBrowser();
        $this->withSession(['login' => $pending])->post(route('two-factor.verify'), ['code' => $this->totp()->getCurrentOtp($adminSecret)])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->login($admin)->assertRedirect(route('two-factor.setup'));

        $otherOwner = $this->enrolledOwner();
        $this->artisan('two-factor:reset', ['email' => $otherOwner->email])->assertSuccessful();
        $this->assertNull($otherOwner->fresh()->two_factor_confirmed_at);
    }

    public function test_joki_and_customer_do_not_need_two_factor_and_config_can_disable_the_requirement(): void
    {
        foreach (['Joki' => 'admin.joki-orders.index', 'Customer' => 'beranda'] as $role => $home) {
            $user = $this->user($role);
            $this->login($user)->assertRedirect(route($home, absolute: false));
            $this->assertAuthenticatedAs($user);
            $this->newBrowser();
        }

        config(['store.staff_2fa_required' => false]);
        $owner = $this->enrolledOwner();
        $this->login($owner)->assertRedirect(route('dashboard', absolute: false))->assertSessionMissing('2fa_passed');
        $this->assertAuthenticatedAs($owner);
        $this->get(route('dashboard'))->assertOk();
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole(Role::findOrCreate($role, 'web'));
    }

    private function enrolledOwner(array $codes = [], string $role = 'Superuser'): User
    {
        return $this->user($role, [
            'two_factor_secret' => $this->totp()->generateSecretKey(32),
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(Hash::driver('bcrypt')->make(...), $codes),
        ]);
    }

    private function totp(): Google2FA
    {
        return new Google2FA();
    }

    private function newBrowser(): void
    {
        session()->invalidate();
        Auth::forgetGuards();
    }

    private function login(User $user, bool $remember = false)
    {
        return $this->post(route('login'), ['email' => $user->email, 'password' => 'password', 'remember' => $remember]);
    }

    private function makeSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
    }

    private function order(User $worker, string $status): JokiOrder
    {
        $gameId = DB::table('kategori_game')->insertGetId([
            'name' => 'Game', 'code' => Str::random(6), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $serviceId = DB::table('list_jokis')->insertGetId([
            'game_id' => $gameId, 'judul' => 'Joki', 'harga' => 10000, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return JokiOrder::create([
            'list_joki_id' => $serviceId,
            'order_number' => JokiOrder::generateOrderNumber(),
            'user_id' => User::factory()->create()->id,
            'assigned_user_id' => $worker->id,
            'game_user_id' => '1000',
            'service_snapshot' => ['judul' => 'Joki'],
            'amount' => 10000,
            'payment_status' => 'paid',
            'status' => $status,
        ]);
    }

    private function google(User $user): void
    {
        $googleUser = (new GoogleUser())->map(['id' => $user->google_id, 'email' => $user->email]);
        Socialite::shouldReceive('driver->user')->once()->andReturn($googleUser);
    }
}
