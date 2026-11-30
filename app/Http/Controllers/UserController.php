<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccessCatalog;
use App\Support\StaffAccountAccess;
use App\Support\StaffSecurity;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('read konfigurasi/user');
        $roles = Role::where('guard_name', 'web')->where('name', '!=', 'Customer')->orderBy('id')->get();
        $filters = $request->validate([
            'role' => ['nullable', Rule::in($roles->pluck('name'))],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $staff = User::whereHas('roles', fn ($roles) => $roles->where('name', '!=', 'Customer'))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->role($role))
            ->when(isset($filters['status']), function ($query) use ($filters) {
                if ($filters['status'] === 'active') {
                    $query->active();
                } else {
                    $query->where(fn ($query) => $query->where('is_active', false)->orWhere('status', '!=', 'active'));
                }
            })
            ->with('roles')->withCount('activeJokiOrders')->orderBy('name')->paginate(25)->withQueryString();

        return view('konfigurasi.user', [
            'title' => 'Kelola Staf',
            'staff' => $staff,
            'roles' => $roles,
            'activeOwners' => StaffAccountAccess::activeOwners(),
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
        Gate::authorize('create konfigurasi/user');
        if (is_string($request->input('role')) && strcasecmp($request->input('role'), 'Superuser') === 0) {
            abort_unless($request->user()->hasRole('Superuser'), 403);
            throw ValidationException::withMessages(['role' => 'Gunakan Ubah jabatan untuk menunjuk Owner baru.']);
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\r\n]/', 'unique:users,email'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web'), Rule::notIn(['Superuser', 'Customer'])],
            'password' => ['prohibited'],
        ]);

        $user = DB::transaction(function () use ($data, $request) {
            $role = Role::where('name', $data['role'])->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            abort_if(in_array($role->name, ['Superuser', 'Customer'], true), 403);
            $user = User::create(['name' => $data['name'], 'email' => $data['email']]);
            $user->assignRole($role);

            activity('akses')->performedOn($user)->causedBy($request->user())
                ->withProperties(['role' => $data['role']])->log('role diberikan');

            return $user;
        });

        return $this->sendLink($user, 'Akun staf dibuat. ');
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        return $this->withStaffAccount($request, $user, 'reset-password', fn ($target) => $this->sendLink($target));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        $affectedOrders = $this->withStaffAccount($request, $user, $active ? 'enable' : 'disable', function ($target, $actor) use ($active) {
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

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $name = $request->validate([
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web'), Rule::notIn(['Customer'])],
        ])['role'];

        $orders = $this->withStaffAccount($request, $user, 'role', function ($target, $actor) use ($name) {
            $role = Role::where('guard_name', 'web')->where('name', $name)->lockForUpdate()->firstOrFail();
            $name = $role->name;
            abort_if($name === 'Superuser' && ! $actor->hasRole('Superuser'), 403, 'Hanya Owner yang dapat menunjuk Owner baru.');
            abort_if($name === 'Customer', 403);
            $before = $target->getRoleNames();
            $orders = $target->hasRole('Joki') && $name !== 'Joki' ? $target->activeJokiOrders()->count() : null;
            if ($before->all() !== [$name]) {
                $target->syncRoles([$role]);
                StaffSecurity::revokeSessions($target);
                activity('akses')->performedOn($target)->causedBy($actor)
                    ->withProperties(['before' => $before->all(), 'after' => [$name]])->log('Jabatan staf diubah');
            }

            return $orders;
        });

        return redirect()->route('user.index')->with('success', 'Jabatan staf diperbarui.')
            ->with('staff_orders', $orders ? [
                'count' => $orders,
                'url' => route('admin.joki-orders.index', ['assignee' => $user->id, 'status' => 'active']),
            ] : null);
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        $this->withStaffAccount($request, $user, 'reset-two-factor', StaffSecurity::resetTwoFactor(...));

        return redirect()->route('user.index')->with('success', '2FA direset dan sesi staf dicabut.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        try {
            $this->withStaffAccount($request, $user, 'delete', function ($target, $actor) {
                if ($target->hasFinancialRecords() || $target->activeJokiOrders()->exists()) {
                    throw ValidationException::withMessages(['staff' => 'Akun terkait transaksi atau order aktif. Nonaktifkan akun untuk mempertahankan riwayat.']);
                }

                StaffSecurity::revokeSessions($target);
                Password::broker()->deleteToken($target);
                activity('akses')->performedOn($target)->causedBy($actor)->log('Akun staf dihapus');
                $target->delete();
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) !== '23000') {
                throw $exception;
            }

            return back()->with('error', 'Akun masih terhubung dengan riwayat toko. Nonaktifkan akun ini.');
        }

        return redirect()->route('user.index')->with('success', 'Akun staf dihapus.');
    }

    private function withStaffAccount(Request $request, User $user, string $action, callable $change): mixed
    {
        Gate::authorize(($action === 'delete' ? 'delete' : 'update').' konfigurasi/user');

        return DB::transaction(function () use ($request, $user, $action, $change) {
            // Serialize staff mutations that could change which accounts hold the Owner role.
            Role::where('name', 'Superuser')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $actor = $request->user()->fresh();
            abort_unless($actor?->isActive() && $actor->hasAnyRole(AccessCatalog::FULL_ACCESS_ROLES), 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($target->isStaff(), 404);
            $reason = StaffAccountAccess::blockedReason($actor, $target, $action, StaffAccountAccess::activeOwners());
            abort_if($reason !== null, 403, $reason ?? '');

            return $change($target, $actor);
        });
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
