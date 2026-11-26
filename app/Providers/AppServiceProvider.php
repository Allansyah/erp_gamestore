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
        URL::forceScheme('http');
    } else {
        URL::forceScheme('https');
    }

        // Superuser (owner) selalu lolos semua Gate, termasuk permission baru.
        Gate::before(fn ($user) => $user->hasRole('Superuser') ? true : null);
    }
}
