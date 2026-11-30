<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 2 — AUTH-01..05.
 */
class Phase2AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'Customer', 'guard_name' => 'web']);
        Role::create(['name' => 'Superuser', 'guard_name' => 'web']);
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
    }

    private function googleUser(string $id, string $email, bool $verified = true): void
    {
        $user = (new SocialiteUser())->setRaw(['email_verified' => $verified])
            ->map(['id' => $id, 'name' => 'Google User', 'email' => $email]);

        Socialite::shouldReceive('driver->user')->andReturn($user);
    }

    private function akunId(): int
    {
        $gameId = DB::table('kategori_game')->insertGetId(['name' => 'G', 'code' => 'G1', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('akun_game')->insertGetId(['game_id' => $gameId, 'judul' => 'A', 'harga_jual' => 1000, 'status' => 'ready', 'created_at' => now(), 'updated_at' => now()]);
    }

    // AUTH-03
    public function test_registration_sends_verification_email_and_user_is_unverified(): void
    {
        Notification::fake();

        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@test.com', 'password' => 'password1', 'password_confirmation' => 'password1']);

        $user = User::where('email', 'baru@test.com')->first();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_still_succeeds_when_smtp_is_down(): void
    {
        // SMTP ke port yang tidak ada → pengiriman gagal, registrasi tetap jalan
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.timeout' => 1]);

        $this->post('/register', ['name' => 'Baru', 'email' => 'smtpdown@test.com', 'password' => 'password1', 'password_confirmation' => 'password1'])
            ->assertRedirect(route('beranda', absolute: false));

        $this->assertAuthenticated();
    }

    public function test_unverified_customer_cannot_checkout_until_verified(): void
    {
        $akunId = $this->akunId();
        $user = User::factory()->unverified()->create();
        $user->assignRole('Customer');

        $this->actingAs($user)->get("/payment/checkout/{$akunId}")->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->post("/payment/create-invoice/{$akunId}")->assertRedirect(route('verification.notice'));

        $user->markEmailAsVerified();
        $this->actingAs($user->fresh())->get("/payment/checkout/{$akunId}")->assertOk();
    }

    // AUTH-04
    public function test_reset_token_cannot_be_reused_and_old_password_stops_working(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'])
            ->assertSessionHasNoErrors();
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'lagi-12345', 'password_confirmation' => 'lagi-12345'])
            ->assertSessionHasErrors('email');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reset_link_message_does_not_reveal_whether_email_exists(): void
    {
        Notification::fake();
        $known = User::factory()->create();

        $this->post('/forgot-password', ['email' => 'tidak-ada@test.com'])->assertSessionHasNoErrors();
        $unknownStatus = session('status');

        $this->post('/forgot-password', ['email' => $known->email])->assertSessionHasNoErrors();
        $this->assertSame($unknownStatus, session('status'));

        // Permintaan ulang (di-throttle broker) juga tidak membedakan
        $this->post('/forgot-password', ['email' => $known->email])->assertSessionHasNoErrors();
        $this->assertSame($unknownStatus, session('status'));
        Notification::assertSentToTimes($known, ResetPassword::class, 1);
    }

    public function test_forgot_and_reset_pages_use_storefront_layout(): void
    {
        $this->followingRedirects()->from('/forgot-password')->post('/forgot-password', ['email' => 'siapa@test.com'])
            ->assertOk()->assertSee('Lupa Password')->assertSee('Kirim Link Reset')
            ->assertSee('Jika email tersebut terdaftar')->assertDontSee('--}}', false);

        $this->get('/reset-password/token-abc?email=a@test.com')
            ->assertOk()->assertSee('Buat Password Baru')
            ->assertSee('name="token" value="token-abc"', false)->assertSee('value="a@test.com"', false);
    }

    public function test_verify_and_confirm_pages_use_storefront_layout(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')->assertOk()
            ->assertSee('Verifikasi Email')->assertSee($user->email)->assertSee('Kirim Ulang Email Verifikasi');
        $this->actingAs($user)->get('/confirm-password')->assertOk()->assertSee('Konfirmasi Password');
    }

    public function test_google_only_user_can_set_password_via_forgot_password_then_login_manually(): void
    {
        Notification::fake();
        $this->googleUser('g-lupa', 'lupa@gmail.com');
        $this->get('/auth/google/callback');
        auth()->logout();
        $user = User::where('google_id', 'g-lupa')->first();

        // Belum punya password → login manual ditolak dengan pesan biasa (bukan error 500)
        $this->post('/login', ['email' => 'lupa@gmail.com', 'password' => 'apa-saja'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/forgot-password', ['email' => 'lupa@gmail.com']);
        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });

        $this->post('/reset-password', ['token' => $token, 'email' => 'lupa@gmail.com', 'password' => 'manual-12345', 'password_confirmation' => 'manual-12345'])
            ->assertSessionHasNoErrors();

        $this->post('/login', ['email' => 'lupa@gmail.com', 'password' => 'manual-12345'])->assertRedirect(route('beranda', absolute: false));
        $this->assertAuthenticatedAs($user);

        // Login Google tetap bisa dipakai
        auth()->logout();
        $this->get('/auth/google/callback');
        $this->assertAuthenticatedAs($user);
    }

    // AUTH-05
    public function test_profile_updates_username_phone_and_reverifies_changed_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', [
            'name' => 'Nama', 'email' => 'email-baru@test.com', 'username' => 'pembeli_1', 'phone' => '081234567890', 'current_password' => 'password',
            'status' => 'inactive',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('pembeli_1', $user->username);
        $this->assertSame('081234567890', $user->phone);
        $this->assertSame('active', $user->status, 'Status tidak boleh bisa diubah dari profil');
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_profile_rejects_invalid_phone_and_username(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'N', 'email' => $user->email, 'phone' => 'abc', 'username' => 'a b'])
            ->assertSessionHasErrors(['phone', 'username']);
    }

    // AUTH-01
    public function test_logged_in_customer_visiting_login_goes_to_storefront_not_403(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Customer');

        $this->actingAs($user)->get('/login')->assertRedirect(route('beranda'));
    }

    public function test_customer_with_stale_admin_intended_url_lands_on_storefront_not_403(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Customer');

        // Tamu membuka halaman admin → URL disimpan sebagai "intended"
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('beranda', absolute: false));
    }

    public function test_customer_keeps_intended_customer_url_after_login(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Customer');

        $this->get('/payment/history')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/payment/history'));
    }

    public function test_staff_keeps_intended_admin_url_when_two_factor_is_disabled(): void
    {
        config(['store.staff_2fa_required' => false]);
        $user = User::factory()->create();
        $user->assignRole('Superuser');

        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(url('/dashboard'));
    }

    public function test_google_customer_with_stale_admin_intended_url_lands_on_storefront(): void
    {
        $this->get('/dashboard');
        $this->googleUser('g-789', 'baru789@gmail.com');

        $this->get('/auth/google/callback')->assertRedirect(route('beranda', absolute: false));
    }

    public function test_login_page_renders_single_form_without_broken_comment(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Masuk Sekarang'));
        $this->assertStringNotContainsString('--}}', $html);
    }

    public function test_login_page_shows_error_message(): void
    {
        $user = User::factory()->create();

        $this->followingRedirects()->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSee(__('auth.failed'));
    }

    public function test_registration_is_throttled(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/register', ['name' => 'x', 'email' => "x{$i}@test.com", 'password' => 'p', 'password_confirmation' => 'q']);
        }

        $this->post('/register', ['name' => 'x', 'email' => 'x9@test.com', 'password' => 'p', 'password_confirmation' => 'q'])->assertStatus(429);
    }

    // AUTH-02
    public function test_google_new_user_becomes_verified_customer(): void
    {
        $this->googleUser('g-123', 'Gmail.User@gmail.com');

        $this->get('/auth/google/callback')->assertRedirect(route('beranda', absolute: false));

        $user = User::where('google_id', 'g-123')->first();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('gmail.user@gmail.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
        $this->assertSame(['Customer'], $user->getRoleNames()->all());
    }

    public function test_google_unverified_email_requires_verification(): void
    {
        Notification::fake();
        $this->googleUser('g-456', 'belum@gmail.com', verified: false);

        $this->get('/auth/google/callback');

        $user = User::where('google_id', 'g-456')->first();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_google_returning_user_logs_in_without_duplicate(): void
    {
        $this->googleUser('g-123', 'a@gmail.com');
        $this->get('/auth/google/callback');
        auth()->logout();

        $this->get('/auth/google/callback');

        $this->assertSame(1, User::where('google_id', 'g-123')->count());
        $this->assertAuthenticated();
    }

    public function test_google_does_not_auto_link_existing_local_account(): void
    {
        $owner = User::factory()->create(['email' => 'owner@gmail.com']);
        $owner->assignRole('Superuser');
        $this->googleUser('g-attacker', 'owner@gmail.com');

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull($owner->fresh()->google_id);
    }

    public function test_google_invalid_state_is_rejected(): void
    {
        Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException());

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_button_hidden_and_redirect_blocked_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/login')->assertOk()->assertDontSee('Masuk dengan Google');
        $this->get('/auth/google/redirect')->assertRedirect(route('login'));
    }
}
