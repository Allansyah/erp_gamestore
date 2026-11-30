<?php

use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureDeveloperTools;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\EnsureStaffOwner;
use App\Http\Middleware\EnsureTwoFactorPassed;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'staff' => \App\Http\Middleware\EnsureStaff::class,
            'topup.enabled' => \App\Http\Middleware\EnsureTopupEnabled::class,
        ]);

        // Validate the web session before updating chat presence.
        $middleware->web(append: [
            EnsureActiveAccount::class,
            EnsureTwoFactorPassed::class,
            \App\Http\Middleware\TrackLastSeen::class,
        ]);

        // User yang sudah login & membuka halaman tamu (login/register) → ke beranda/dashboard sesuai role
        $middleware->redirectUsersTo(fn ($request) => route($request->user()->homeRoute()));

        foreach ([EnsureActiveAccount::class, EnsureTwoFactorPassed::class] as $check) {
            $middleware->prependToPriorityList(
                before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
                prepend: $check,
            );
        }

        // Check access before resolving route parameters.
        foreach ([EnsureStaff::class, EnsureStaffOwner::class, EnsureDeveloperTools::class] as $check) {
            $middleware->prependToPriorityList(
                before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
                prepend: $check,
            );
        }

        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\StoreMaintenance::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['ovo_phone', 'code', 'recovery_code']);
    })->create();
