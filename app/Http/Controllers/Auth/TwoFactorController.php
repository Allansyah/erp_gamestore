<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\StaffLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function __construct(private Google2FA $totp) {}

    public function setup(Request $request): Response|RedirectResponse
    {
        if (! ($user = $this->pendingUser($request))) {
            return $this->restart($request);
        }

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.challenge');
        }

        $stored = $request->session()->get('login.secret');
        $secret = $stored ? Crypt::decryptString($stored) : $this->totp->generateSecretKey(32);
        if (! $stored) {
            $request->session()->put('login.secret', Crypt::encryptString($secret));
        }

        return response()->view('auth.two-factor-setup', [
            'otpauthUri' => $this->totp->getQRCodeUrl(config('store.name'), $user->email, $secret),
            'secret' => implode(' ', str_split($secret, 4)),
        ])->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function enable(Request $request): Response|RedirectResponse
    {
        return DB::transaction(function () use ($request) {
            if (! ($user = $this->pendingUser($request, lock: true))) {
                return $this->restart($request);
            }

            if ($user->two_factor_confirmed_at) {
                return redirect()->route('two-factor.challenge');
            }

            $this->limit($user);
            $data = $request->validate(['code' => ['required', 'digits:6']]);
            $stored = $request->session()->get('login.secret');
            $secret = $stored ? Crypt::decryptString($stored) : null;
            if (! $secret || ! $this->totp->verifyKey($secret, $data['code'], 1)) {
                throw ValidationException::withMessages(['code' => 'Kode autentikator tidak valid.']);
            }

            $recoveryCodes = [];
            for ($i = 0; $i < 8; $i++) {
                $recoveryCodes[] = implode('-', str_split(bin2hex(random_bytes(8)), 4));
            }

            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => array_map(Hash::driver('bcrypt')->make(...), $recoveryCodes),
                'two_factor_confirmed_at' => now(),
            ])->save();
            activity('akses')->performedOn($user)->causedBy($user)->log('2FA diaktifkan');

            $continueUrl = $this->complete($request, $user)->getTargetUrl();

            return response()->view('auth.two-factor-recovery-codes', compact('recoveryCodes', 'continueUrl'))
                ->header('Cache-Control', 'no-store')->header('Referrer-Policy', 'no-referrer');
        });
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! ($user = $this->pendingUser($request))) {
            return $this->restart($request);
        }

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.setup');
        }

        return response()->view('auth.two-factor-challenge')->header('Cache-Control', 'no-store');
    }

    public function verify(Request $request): RedirectResponse
    {
        return DB::transaction(function () use ($request) {
            if (! ($user = $this->pendingUser($request, lock: true))) {
                return $this->restart($request);
            }

            if (! $user->two_factor_confirmed_at) {
                return redirect()->route('two-factor.setup');
            }

            $this->limit($user);
            $data = $request->validate([
                'code' => ['required_without:recovery_code', 'prohibits:recovery_code', 'nullable', 'digits:6'],
                'recovery_code' => ['required_without:code', 'nullable', 'string', 'max:64'],
            ]);

            if (isset($data['recovery_code'])) {
                $remaining = $this->consumeRecoveryCode($user, $data['recovery_code']);

                return $this->complete($request, $user)
                    ->with('two_factor_notice', "Kode pemulihan dipakai. Sisa kode pemulihan: {$remaining}.");
            }

            if (! $this->totp->verifyKey($user->two_factor_secret, $data['code'], 1)) {
                throw ValidationException::withMessages(['code' => 'Kode autentikator tidak valid.']);
            }

            return $this->complete($request, $user);
        });
    }

    private function consumeRecoveryCode(User $user, #[\SensitiveParameter] string $code): int
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $index => $hash) {
            if (Hash::driver('bcrypt')->check(Str::lower(trim($code)), $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();
                activity('akses')->performedOn($user)->causedBy($user)
                    ->withProperties(['remaining' => count($codes)])->log('Kode pemulihan 2FA digunakan');

                return count($codes);
            }
        }

        throw ValidationException::withMessages(['recovery_code' => 'Kode pemulihan tidak valid atau sudah digunakan.']);
    }

    private function limit(User $user): void
    {
        $key = 'two-factor:'.$user->id;
        abort_if(RateLimiter::hit($key, 60) > 5, 429, 'Terlalu banyak percobaan. Silakan coba lagi nanti.', [
            'Retry-After' => RateLimiter::availableIn($key),
        ]);
    }

    private function pendingUser(Request $request, bool $lock = false): ?User
    {
        $login = $request->session()->get('login');
        if (! $login || $login['expires_at'] <= now()->timestamp) {
            return null;
        }

        $query = User::query();
        $user = ($lock ? $query->lockForUpdate() : $query)->find($login['id']);

        return $user && $user->isActive() && $user->requiresTwoFactor()
            && hash_equals($login['proof'], StaffLogin::pendingProof($user)) ? $user : null;
    }

    private function restart(Request $request): RedirectResponse
    {
        $request->session()->forget('login');

        return redirect()->route('login')->withErrors(['email' => 'Silakan masuk kembali untuk melanjutkan.']);
    }

    private function complete(Request $request, User $user): RedirectResponse
    {
        return StaffLogin::complete($request, $user, $request->session()->get('login.remember', false), twoFactorPassed: true);
    }
}
