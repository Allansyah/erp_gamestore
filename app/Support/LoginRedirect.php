<?php

namespace App\Support;

use App\Http\Middleware\EnsureStaff;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class LoginRedirect
{
    // AUTH-01: tujuan sesudah login. URL "intended" ke area staf diabaikan untuk non-staf
    // (mis. tamu sempat membuka /dashboard lalu login sebagai Customer → jangan berakhir di 403).
    public static function to(User $user): RedirectResponse
    {
        $intended = session('url.intended');

        if ($intended && ! $user->isStaff() && self::isStaffUrl($intended)) {
            session()->forget('url.intended');
        }

        return redirect()->intended(route($user->homeRoute(), absolute: false));
    }

    private static function isStaffUrl(string $url): bool
    {
        try {
            $middleware = Route::getRoutes()->match(Request::create($url))->gatherMiddleware();
        } catch (\Throwable) {
            return false;
        }

        return in_array('staff', $middleware, true) || in_array(EnsureStaff::class, $middleware, true);
    }
}
