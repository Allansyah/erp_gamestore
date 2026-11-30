<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Support\AccessCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class AksesRoleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read konfigurasi/akses-role');

        $roles = Role::where('guard_name', 'web')->withCount('users')->orderBy('id')->get();
        $role = $request->filled('role') ? $roles->find($request->integer('role')) : $roles->first();
        abort_if($request->filled('role') && ! $role, 404);

        $permissions = DB::table('permissions')->where('guard_name', 'web')->orderBy('name')->pluck('id', 'name');
        $modules = config('access_modules');
        foreach ($permissions->keys()->diff(AccessCatalog::names()) as $name) {
            [$action, $key] = array_pad(explode(' ', $name, 2), 2, '');
            if (! isset($modules[$key])) {
                $modules[$key] = ['key' => $key, 'label' => $key, 'group' => 'Izin Manual',
                    'description' => 'Izin yang ditambahkan di luar katalog.', 'actions' => []];
            }
            $modules[$key]['actions'][] = $action;
        }

        $groups = collect($modules)->groupBy('group');
        $locked = in_array($role?->name, AccessCatalog::FULL_ACCESS_ROLES, true);
        $editable = $role && ! $locked && Gate::allows('update konfigurasi/akses-role');
        $selected = $role?->permissions()->pluck('permissions.id')->all() ?? [];

        return view('konfigurasi.aksesrole', compact('roles', 'role', 'groups', 'permissions', 'selected', 'locked', 'editable') + [
            'title' => 'Akses Jabatan',
        ]);
    }

    public function preview(Request $request, Role $role)
    {
        $this->authorizeChange($role);

        return response()->json($this->changes($request, $role));
    }

    public function update(Request $request, Role $role)
    {
        $this->authorizeChange($role);
        $request->validate(['preview' => ['required', 'string', 'size:64']]);

        $saved = DB::transaction(function () use ($request, $role) {
            $role = Role::lockForUpdate()->findOrFail($role->id);
            $this->authorizeChange($role);
            $changes = $this->changes($request, $role);

            if (! hash_equals($changes['preview'], $request->input('preview'))) {
                return false;
            }

            if ($changes['granted'] || $changes['revoked']) {
                $role->syncPermissions($changes['selected']);
                DB::afterCommit(fn () => app(PermissionRegistrar::class)->forgetCachedPermissions());
                activity('akses')->performedOn($role)->causedBy($request->user())->withProperties([
                    'granted' => array_column($changes['granted'], 'name'),
                    'revoked' => array_column($changes['revoked'], 'name'),
                ])->log('Akses jabatan diperbarui');
            }

            return true;
        }, 3);

        return redirect()->route('akses-role.index', ['role' => $role->id])->with(
            $saved ? 'success' : 'error',
            $saved ? 'Akses jabatan disimpan.' : 'Akses telah berubah. Tinjau ringkasan terbaru sebelum menyimpan.'
        );
    }

    private function authorizeChange(Role $role): void
    {
        Gate::authorize('update konfigurasi/akses-role');
        abort_if($role->guard_name !== 'web' || in_array($role->name, AccessCatalog::FULL_ACCESS_ROLES, true), 403);
    }

    private function changes(Request $request, Role $role): array
    {
        $data = $request->validate([
            'permissions' => ['sometimes', 'array', 'max:1000'],
            'permissions.*' => ['required', 'integer', 'distinct', Rule::exists('permissions', 'id')->where('guard_name', 'web')],
        ]);

        $permissions = DB::table('permissions')->where('guard_name', 'web')->orderBy('name')->pluck('name', 'id');
        $current = $role->permissions()->orderBy('name')->pluck('name');
        $wanted = $permissions->only($data['permissions'] ?? []);
        $automaticallyRevoked = $wanted->filter(function (string $name) use ($wanted, $permissions) {
            [$action, $key] = array_pad(explode(' ', $name, 2), 2, '');

            return in_array($action, ['create', 'update', 'delete'], true)
                && $permissions->contains('read '.$key) && ! $wanted->contains('read '.$key);
        });
        $wanted = $wanted->diff($automaticallyRevoked);

        return [
            'selected' => $wanted->keys()->values()->all(),
            'granted' => $wanted->diff($current)->map(AccessCatalog::describe(...))->values()->all(),
            'revoked' => $current->diff($wanted)->map(AccessCatalog::describe(...))->values()->all(),
            'automatic' => $automaticallyRevoked->map(AccessCatalog::describe(...))->values()->all(),
            'preview' => hash('sha256', json_encode([$role->id, $current->all(), $wanted->values()->all()])),
        ];
    }
}
