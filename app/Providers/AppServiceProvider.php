<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Support\AccessCatalog;
use Illuminate\Support\Facades\Event;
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

        Event::listen([
            'eloquent.created: '.\App\Models\Permission::class,
            'eloquent.created: '.\Spatie\Permission\Models\Permission::class,
        ], function ($permission) {
            if ($permission->guard_name === 'web') {
                AccessCatalog::grantFullAccess($permission->id);
            }
        });

        Gate::before(function ($user, string $ability) {
            if ($ability === 'delete konfigurasi/activity-log') {
                return false;
            }

            if (preg_match('~^(?:read|create|update|delete) konfigurasi(?:/|$)~', $ability)
                && $user->getRoleNames()->diff(['Joki', 'Customer'])->isEmpty()) {
                return false;
            }

            return $ability !== 'manage developer-tools' && $user->hasRole('Superuser') ? true : null;
        });
    }
}
