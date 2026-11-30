<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Support\AccessCatalog;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PermissionController extends Controller
{
    public function index()
    {
        Gate::authorize('read konfigurasi/permissions');

        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get()->groupBy(
            fn ($permission) => AccessCatalog::describe($permission->name)['key']
        );
        $catalogPermissions = AccessCatalog::names();
        $menuPermissions = DB::table('navigations')->get(['url', 'required_permission'])->flatMap(
            fn ($menu) => ['read '.trim($menu->url, '/'), $menu->required_permission]
        );

        return view('konfigurasi.permissions', [
            'title' => 'Izin (Permissions)',
            'permissions' => $permissions,
            'catalog' => config('access_modules'),
            'protected' => $catalogPermissions->merge($menuPermissions),
            'catalogPermissions' => $catalogPermissions,
        ]);
    }

    public function sync()
    {
        Gate::authorize('create konfigurasi/permissions');
        $created = DB::transaction(fn () => AccessCatalog::sync(), 3);

        return back()->with('success', "Sinkronisasi selesai. {$created} izin baru dibuat. Owner dan Admin mendapat semua izin.");
    }

    public function store(Request $request)
    {
        Gate::authorize('create konfigurasi/permissions');

        $data = $request->validate([
            'action' => ['required', Rule::in(['read', 'create', 'update', 'delete'])],
            'path' => ['required', 'string', 'max:245', 'regex:~\A[a-z0-9-]+(?:/[a-z0-9-]+)*\z~',
                Rule::notIn([...AccessCatalog::RETIRED_MODULES, 'master', 'purchasing'])],
        ]);
        $name = $data['action'].' '.$data['path'];
        abort_if($name === 'delete konfigurasi/activity-log', 403);

        try {
            DB::transaction(function () use ($name) {
                $permission = new Permission(['name' => $name, 'guard_name' => 'web']);
                $permission->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['path' => 'Izin ini sudah ada.']);
        }

        return back()->with('success', 'Izin ditambahkan untuk Owner dan Admin.');
    }

    public function destroy(Permission $permission)
    {
        Gate::authorize('delete konfigurasi/permissions');
        abort_unless($permission->guard_name === 'web', 404);

        DB::transaction(function () use ($permission) {
            $permission = Permission::lockForUpdate()->findOrFail($permission->id);
            abort_if(AccessCatalog::names()->contains($permission->name), 403);
            abort_if(DB::table('navigations')->get(['url', 'required_permission'])->contains(fn ($menu) =>
                $menu->required_permission === $permission->name || 'read '.trim($menu->url, '/') === $permission->name
            ), 403);

            $permission->delete();
        }, 3);

        return back()->with('success', 'Izin manual dihapus.');
    }
}
