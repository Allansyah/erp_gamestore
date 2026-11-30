<?php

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

        // Status online chat: catat "terakhir aktif" user login (maks. 1 UPDATE per menit per user)
        $middleware->web(append: [\App\Http\Middleware\TrackLastSeen::class]);

        // User yang sudah login & membuka halaman tamu (login/register) → ke beranda/dashboard sesuai role
        $middleware->redirectUsersTo(fn ($request) => route($request->user()->homeRoute()));

        // Cek staf sebelum route model binding (non-staf dapat 403, bukan 404)
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\EnsureStaff::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\StoreMaintenance::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['ovo_phone']);
    })->create();
