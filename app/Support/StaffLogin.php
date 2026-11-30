<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StaffLogin
{
    public static function afterFirstFactor(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        if ($user->requiresTwoFactor()) {
            return self::startTwoFactor($request, $user, $remember);
        }

        return self::complete($request, $user, $remember);
    }

    public static function startTwoFactor(Request $request, User $user, bool $remember): RedirectResponse
    {
        $session = $request->session();
        $session->migrate(true);
        $session->regenerateToken();
        $session->forget(['2fa_passed', 'auth.password_confirmed_at', 'auth.staff_session_version']);
        $session->put('login', [
            'id' => $user->id,
            'proof' => self::pendingProof($user),
            'remember' => $remember,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route($user->two_factor_confirmed_at ? 'two-factor.challenge' : 'two-factor.setup');
    }

    public static function pendingProof(User $user): string
    {
        return hash('sha256', $user->id.'|'.$user->staff_session_version.'|'.$user->getAuthPassword());
    }

    public static function complete(Request $request, User $user, bool $remember, bool $twoFactorPassed = false): RedirectResponse
    {
        $session = $request->session();
        $session->forget(['login', '2fa_passed', 'auth.password_confirmed_at']);
        $session->put('auth.staff_session_version', $user->staff_session_version);

        if ($twoFactorPassed) {
            $session->put('2fa_passed', $user->id);
        }

        Auth::guard('web')->login($user, $remember);
        $session->regenerateToken();
        self::recordLogin($user);

        return LoginRedirect::to($user);
    }

    public static function recordLogin(User $user): void
    {
        $user->forceFill(['last_login_at' => now()])->save();
    }
}
