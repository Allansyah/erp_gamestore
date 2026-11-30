<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index()
    {
        Gate::authorize('read konfigurasi/role');

        $roles = Role::where('guard_name', 'web')->with('permissions')->withCount('users')->orderBy('id')->get();

        return view('konfigurasi.role', ['title' => 'Jabatan (Roles)', 'roles' => $roles]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create konfigurasi/role');
        $data = $this->validateRole($request) + $request->validate([
            'copy_from' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('guard_name', 'web')],
        ]);

        DB::transaction(function () use ($data) {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web', 'description' => $data['description'] ?? null]);
            if ($data['copy_from'] ?? null) {
                $source = Role::findOrFail($data['copy_from']);
                $role->syncPermissions($source->permissions);
            }
        }, 3);

        return redirect()->route('role.index')->with('success', 'Jabatan baru dibuat.');
    }

    public function update(Request $request, Role $role)
    {
        Gate::authorize('update konfigurasi/role');
        $this->ensureCustom($role);
        $role->update($this->validateRole($request, $role));

        return back()->with('success', 'Jabatan diperbarui.');
    }

    public function destroy(Role $role)
    {
        Gate::authorize('delete konfigurasi/role');
        $this->ensureCustom($role);

        DB::transaction(function () use ($role) {
            $role = Role::lockForUpdate()->findOrFail($role->id);
            abort_if($role->users()->exists(), 403, 'Jabatan masih dipakai pengguna.');
            $role->delete();
        }, 3);

        return back()->with('success', 'Jabatan dihapus.');
    }

    private function validateRole(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::notIn(['Owner', 'Admin', ...User::BUILT_IN_ROLES]),
                Rule::unique('roles')->where('guard_name', 'web')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function ensureCustom(Role $role): void
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if(in_array($role->name, User::BUILT_IN_ROLES, true), 403);
    }
}
