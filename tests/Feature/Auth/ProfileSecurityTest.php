<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Profil & Keamanan (29-11-2026): ganti email wajib password, akun Google buat password lewat email,
 * keluar dari perangkat lain, aturan kekuatan password, tampilan sesuai peran.
 */
class ProfileSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function googleUser(): User
    {
        $user = User::factory()->create(['google_id' => 'g-123']);
        $user->forceFill(['password' => null])->save();

        return $user->refresh();
    }

    public function test_changing_email_requires_current_password(): void
    {
        $user = User::factory()->create(['email' => 'lama@test.com']);

        $this->actingAs($user)->patch('/profile', ['name' => 'N', 'email' => 'baru@test.com'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->patch('/profile', ['name' => 'N', 'email' => 'baru@test.com', 'current_password' => 'salah'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('lama@test.com', $user->refresh()->email);

        $this->actingAs($user)->patch('/profile', ['name' => 'N', 'email' => 'baru@test.com', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertSame('baru@test.com', $user->refresh()->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_name_change_without_email_change_needs_no_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Nama Baru', 'email' => $user->email])
            ->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $user->refresh()->name);
    }

    public function test_google_user_without_password_cannot_change_email_until_password_created(): void
    {
        $user = $this->googleUser();

        $this->actingAs($user)->patch('/profile', ['name' => 'N', 'email' => 'lain@test.com'])
            ->assertSessionHasErrors('email');
        $this->assertNotSame('lain@test.com', $user->refresh()->email);
    }

    public function test_google_user_can_request_create_password_link(): void
    {
        Notification::fake();
        $user = $this->googleUser();

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Buat Password');
        $this->actingAs($user)->post('/profile/buat-password')->assertSessionHas('status', 'password-link-sent');
        Notification::assertSentTo($user, ResetPassword::class);

        // Mengganti password lewat form biasa ditolak dengan petunjuk yang jelas
        $this->actingAs($user)->put('/password', ['current_password' => 'x', 'password' => 'abc12345', 'password_confirmation' => 'abc12345'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }

    public function test_user_with_password_does_not_get_create_password_link(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/buat-password')->assertSessionHas('status', 'password-exists');
        Notification::assertNothingSent();
    }

    public function test_logged_in_user_can_request_reset_link_to_own_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'pemilik@test.com']);
        $other = User::factory()->create(['email' => 'orang.lain@test.com']);

        $this->actingAs($user)->get('/profile')->assertOk()->assertSee('Kirim link reset ke email saya');
        // Email di input diabaikan: link hanya ke email akun yang login
        $this->actingAs($user)->post('/profile/kirim-link-reset', ['email' => 'orang.lain@test.com'])
            ->assertSessionHas('status', 'password-reset-link-sent');

        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertNotSentTo($other, ResetPassword::class);
        $this->get('/bantuan')->assertOk()->assertSee('Saya lupa password')->assertSee('Kirim link reset ke email saya');
    }

    public function test_logout_other_devices_removes_only_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'sesi-hp-lain', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-orang-lain', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->actingAs($user)->post('/profile/keluar-perangkat-lain', ['password' => 'salah'])
            ->assertSessionHasErrorsIn('logoutOthers', 'password');
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-hp-lain']);

        $this->actingAs($user)->post('/profile/keluar-perangkat-lain', ['password' => 'password'])
            ->assertSessionHas('status', 'other-devices-logged-out');
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-hp-lain']);
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-orang-lain']);
    }

    public function test_password_strength_rules(): void
    {
        // Pembeli: min 8 + huruf & angka
        $this->post('/register', ['name' => 'A', 'email' => 'a@test.com', 'password' => 'hanyahuruf', 'password_confirmation' => 'hanyahuruf'])
            ->assertSessionHasErrors('password');
        $this->post('/register', ['name' => 'A', 'email' => 'a@test.com', 'password' => '12345678', 'password_confirmation' => '12345678'])
            ->assertSessionHasErrors('password');

        // Admin: ganti password wajib 12 karakter lengkap
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Administrator'));
        $this->actingAs($admin)->from('/profile')->put('/password', ['current_password' => 'password', 'password' => 'biasa123', 'password_confirmation' => 'biasa123'])
            ->assertSessionHasErrorsIn('updatePassword', 'password');
        $this->actingAs($admin)->from('/profile')->put('/password', ['current_password' => 'password', 'password' => 'Mandor#Jawa-2026!', 'password_confirmation' => 'Mandor#Jawa-2026!'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Mandor#Jawa-2026!', $admin->refresh()->password));
    }

    public function test_admin_reset_password_requires_strong_password_only_with_valid_token(): void
    {
        $admin = User::factory()->create(['email' => 'admin@test.com']);
        $admin->assignRole(Role::findOrCreate('Administrator'));
        $token = Password::broker()->createToken($admin);

        $this->post('/reset-password', ['token' => $token, 'email' => 'admin@test.com', 'password' => 'biasa123', 'password_confirmation' => 'biasa123'])
            ->assertSessionHasErrors('password');

        // Token palsu: pesan sama seperti akun biasa (tidak membocorkan bahwa email ini admin)
        $this->post('/reset-password', ['token' => 'palsu', 'email' => 'admin@test.com', 'password' => 'biasa123', 'password_confirmation' => 'biasa123'])
            ->assertSessionHasErrors('email')->assertSessionDoesntHaveErrors('password');

        $this->post('/reset-password', ['token' => $token, 'email' => 'admin@test.com', 'password' => 'Mandor#Jawa-2026!', 'password_confirmation' => 'Mandor#Jawa-2026!'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Mandor#Jawa-2026!', $admin->refresh()->password));
    }

    public function test_customer_sees_store_layout_and_staff_sees_admin_layout(): void
    {
        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('Customer'));
        $this->actingAs($customer)->get('/profile')->assertOk()
            ->assertSee('Profil &amp; Keamanan', false)->assertSee(route('customer.orders'), false)
            ->assertDontSee('FK - STORE')->assertDontSee('kt_app_sidebar');

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Administrator'));
        $this->actingAs($admin)->get('/profile')->assertOk()->assertDontSee('FK - STORE')->assertDontSee('ERP PROJECT');
    }

    public function test_google_user_without_password_cannot_delete_account(): void
    {
        $user = $this->googleUser();

        $this->actingAs($user)->delete('/profile', ['password' => 'apa'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($user->fresh());
    }
}
