<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Xendit InvoiceApi selalu memakai default Configuration dengan key dari config (bisa di-mock di test)
        $this->app->bind(\Xendit\Invoice\InvoiceApi::class, function () {
            \Xendit\Configuration::setXenditKey((string) config('xendit.secret_key'));

            return new \Xendit\Invoice\InvoiceApi();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->isLocal()) {
        // Lokal: ikuti skema APP_URL (http://127.0.0.1:8000, atau https saat memakai tunnel ngrok/Herd Share untuk uji webhook)
        URL::forceScheme(str_starts_with((string) config('app.url'), 'https://') ? 'https' : 'http');
    } else {
        URL::forceScheme('https');
    }

        // Aturan password bawaan (daftar/ganti/reset): min 8, huruf + angka. Admin lebih ketat lewat PasswordRules::for().
        \Illuminate\Validation\Rules\Password::defaults(fn () => \App\Support\PasswordRules::standard());

        Gate::before(function ($user, string $ability) {
            if ($ability === 'manage developer-tools') {
                return null;
            }

            if (preg_match('~^(?:read|create|update|delete) konfigurasi/(?:role|permissions|menu|akses-role)$~', $ability)) {
                // Owner (opsi B 30-11-2026) atau akun dengan izin developer
                return $user->hasRole('Superuser') || $user->can('manage developer-tools');
            }

            return $user->hasRole('Superuser') ? true : null;
        });
    }
}
