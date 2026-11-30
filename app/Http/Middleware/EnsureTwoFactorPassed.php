<?php

namespace App\Http\Middleware;

use App\Support\StaffLogin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorPassed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->requiresTwoFactor() || $request->routeIs('logout')) {
            return $next($request);
        }

        $guard = Auth::guard('web');
        if (! $guard->viaRemember() && $request->session()->get('2fa_passed') === $user->id) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson() && ! $request->routeIs('two-factor.*', 'login')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $guard->logoutCurrentDevice();

        return StaffLogin::startTwoFactor($request, $user, $guard->viaRemember());
    }
}
