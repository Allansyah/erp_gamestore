<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\StaffSecurity;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $staff = User::whereHas('roles', fn ($roles) => $roles->where('name', '!=', 'Customer'))
            ->with('roles')->withCount('activeJokiOrders')->orderBy('name')->paginate(25);

        return view('konfigurasi.user', [
            'title' => 'Kelola Staf',
            'staff' => $staff,
            'passwordConfirmed' => time() - $request->session()->get('auth.password_confirmed_at', 0)
                <= (config('auth.password_timeout') ?: 10800),
        ]);
    }

    public function confirm(): RedirectResponse
    {
        return redirect()->route('user.index');
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\r\n]/', 'unique:users,email'],
            'role' => ['required', Rule::in(User::STAFF_INVITE_ROLES)],
            'password' => ['prohibited'],
        ]);

        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create(['name' => $data['name'], 'email' => $data['email']]);
            $user->assignRole(Role::findOrCreate($data['role'], 'web'));

            activity('akses')->performedOn($user)->causedBy($request->user())
                ->withProperties(['role' => $data['role']])->log('role diberikan');

            return $user;
        });

        return $this->sendLink($user, 'Akun staf dibuat. ');
    }

    public function sendResetLink(User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);

        return $this->sendLink($user);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $actor = $request->user();

        $affectedOrders = DB::transaction(function () use ($user, $actor, $active) {
            // Serialize Owner status changes, including two Owners acting on each other.
            Role::where('name', 'Superuser')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            abort_unless($actor->fresh()?->isActive(), 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($target->isStaff(), 404);

            if (! $active && $target->is($actor)) {
                throw ValidationException::withMessages(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }

            if (! $active && $target->hasRole('Superuser') && $target->isActive()
                && ! User::role('Superuser')->active()
                    ->whereKeyNot($target->id)->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Owner aktif terakhir tidak dapat dinonaktifkan.']);
            }

            if ($active === $target->isActive() && $active === $target->is_active) {
                return null;
            }

            $target->is_active = $active;
            if ($active) {
                $target->status = 'active';
                $target->save();
            } else {
                StaffSecurity::revokeSessions($target);
            }

            activity('akses')->performedOn($target)->causedBy($actor)
                ->log($active ? 'Akun staf diaktifkan' : 'Akun staf dinonaktifkan');

            return ! $active && $target->hasRole('Joki') ? $target->activeJokiOrders()->count() : null;
        });

        return redirect()->route('user.index')
            ->with('success', $active ? 'Akun staf aktif.' : 'Akun staf nonaktif.')
            ->with('staff_orders', $affectedOrders === null ? null : [
                'count' => $affectedOrders,
                'url' => route('admin.joki-orders.index', ['assignee' => $user->id, 'status' => 'active']),
            ]);
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        abort_if($user->is($request->user()), 403);

        StaffSecurity::resetTwoFactor($user, $request->user());

        return redirect()->route('user.index')->with('success', '2FA direset dan sesi staf dicabut.');
    }

    private function sendLink(User $user, string $prefix = ''): RedirectResponse
    {
        $result = Password::sendResetLink(['email' => $user->email], function (User $target, string $token) {
            try {
                $target->notify(new ResetPassword($token));
            } catch (\Throwable) {
                Password::broker()->deleteToken($target);
                Log::warning('Gagal mengirim tautan password staf', ['user_id' => $target->id]);

                return 'staff_reset_mail_failed';
            }
        });

        return redirect()->route('user.index')->with(
            $result === Password::RESET_LINK_SENT ? 'success' : 'error',
            $prefix.match ($result) {
                Password::RESET_LINK_SENT => 'Tautan atur password dikirim.',
                Password::RESET_THROTTLED => 'Tunggu sebentar sebelum mengirim ulang tautan.',
                default => 'Tautan atur password gagal dikirim. Silakan coba lagi.',
            },
        );
    }
}
