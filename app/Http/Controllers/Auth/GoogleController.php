<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

/**
 * AUTH-02: Login/daftar dengan Google.
 * - Akun dicocokkan lewat google_id (stabil & unik), bukan email.
 * - Email Google yang sudah terdaftar sebagai akun lokal TIDAK otomatis ditautkan.
 * - Akun baru selalu role Customer; email ditandai terverifikasi hanya bila Google menyatakan terverifikasi.
 */
class GoogleController extends Controller
{
    public function redirect(): RedirectResponse|SymfonyRedirect
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->withErrors(['email' => 'Login dengan Google belum tersedia.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user(); // memvalidasi state (anti-CSRF)
        } catch (\Throwable $e) {
            Log::warning('Google login gagal', ['error' => $e->getMessage()]);
            return $this->fail('Login dengan Google gagal. Silakan coba lagi.');
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());

        if ($googleId === '' || $email === '') {
            return $this->fail('Akun Google tidak memberikan email. Silakan daftar dengan email.');
        }

        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            if (User::where('email', $email)->exists()) {
                return $this->fail('Email ini sudah terdaftar. Silakan masuk dengan email dan password.');
            }

            $raw = $googleUser->user ?? [];
            $emailVerified = (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? false);

            $user = new User([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'status' => 'active',
            ]);
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $emailVerified ? now() : null,
                'password' => null,
            ])->save();

            $user->assignRole(Role::findOrCreate('Customer', 'web'));

            if (! $emailVerified) {
                event(new Registered($user)); // kirim link verifikasi
            }
        }

        if ($user->status !== 'active') {
            return $this->fail('Akun Anda tidak aktif.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route($user->homeRoute(), absolute: false));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
