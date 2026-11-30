<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\StaffLogin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $guard = Auth::guard('web');

        if ($user && ! $user->isActive()) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => User::INACTIVE_MESSAGE]);
        }

        if ($user && ! $guard->viaRemember()
            && $user->staff_session_version !== (int) $request->session()->get('auth.staff_session_version', 0)) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Sesi Anda telah dicabut. Silakan masuk kembali.']);
        }

        if ($user && $guard->viaRemember() && ! $user->requiresTwoFactor()) {
            $request->session()->put('auth.staff_session_version', $user->staff_session_version);
            $request->session()->regenerateToken();
            StaffLogin::recordLogin($user);
        }

        return $next($request);
    }
}
