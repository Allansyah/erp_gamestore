<?php

namespace App\Http\Controllers;

use App\Models\Navigation;
use App\Models\Role;
use App\Support\AccessCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read konfigurasi/menu');

        $menus = Navigation::orderBy('sort')->orderBy('id')->get();
        $roots = $menus->whereNull('main_menu');
        foreach ($roots as $root) {
            $root->setRelation('subMenu', $menus->where('main_menu', $root->id));
        }

        $roles = Role::where('guard_name', 'web')->with('permissions')->orderBy('id')->get();
        $previewRole = $roles->find($request->integer('role')) ?? $roles->first();
        $permissions = $previewRole?->permissions->pluck('name') ?? collect();
        $preview = visibleMenuTree(
            $roots,
            fn ($permission) => $permissions->contains($permission)
                || ($previewRole?->name === 'Superuser' && $permission !== 'manage developer-tools'),
            collect($previewRole ? [$previewRole->name] : []),
        );

        return view('konfigurasi.menu', [
            'title' => 'Menu Sidebar',
            'menus' => $menus,
            'roots' => $roots,
            'roles' => $roles,
            'previewRole' => $previewRole,
            'preview' => $preview,
            'icons' => ['fas fa-home', 'fas fa-folder', 'fas fa-gamepad', 'fas fa-wallet', 'fas fa-users',
                'fas fa-cog', 'fas fa-tools', 'fas fa-headset', 'fas fa-list', 'fas fa-store',
                'fas fa-lock', 'fas fa-history', 'fas fa-key', 'fas fa-chart-line'],
            'catalog' => config('access_modules'),
            'permissions' => AccessCatalog::names()->intersect(DB::table('permissions')->where('guard_name', 'web')->pluck('name')),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create konfigurasi/menu');
        $this->save($request);

        return back()->with('success', 'Menu ditambahkan.');
    }

    public function update(Request $request, Navigation $menu)
    {
        Gate::authorize('update konfigurasi/menu');
        $this->save($request, $menu);

        return back()->with('success', 'Menu diperbarui.');
    }

    public function destroy(Navigation $menu)
    {
        Gate::authorize('delete konfigurasi/menu');

        DB::transaction(function () use ($menu) {
            $menus = Navigation::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($menus->contains(fn ($row) => (int) $row->main_menu === $menu->id)) {
                throw ValidationException::withMessages(['menu' => 'Pindahkan submenu sebelum menghapus induknya.']);
            }
            $entry = $menus->get($menu->id);
            if ($entry) {
                $this->audit($entry, 'Menu dihapus');
                $entry->delete();
            }
        }, 3);

        return back()->with('success', 'Menu dihapus.');
    }

    public function reorder(Request $request)
    {
        Gate::authorize('update konfigurasi/menu');

        $data = $request->validate([
            'items' => ['required', 'array', 'list', 'max:1000'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.main_menu' => ['present', 'nullable', 'integer'],
            'items.*.sort' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        DB::transaction(function () use ($data) {
            $menus = Navigation::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $parents = $menus->pluck('main_menu', 'id');
            foreach ($data['items'] as $item) {
                if (! $menus->has($item['id'])) {
                    throw ValidationException::withMessages(['items' => 'Menu berubah. Muat ulang halaman dan coba lagi.']);
                }
                $parents[$item['id']] = $item['main_menu'];
            }
            $this->validateParents($parents, 'items');

            foreach ($data['items'] as $item) {
                $entry = $menus->get($item['id']);
                $entry->update(['main_menu' => $item['main_menu'], 'sort' => $item['sort']]);
                if ($entry->wasChanged()) {
                    $this->audit($entry, 'Urutan menu diubah');
                }
            }
        }, 3);

        $request->session()->flash('success', 'Urutan menu disimpan.');

        return response()->json(['message' => 'Urutan menu disimpan.']);
    }

    private function save(Request $request, ?Navigation $menu = null): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required_without:route_name', 'nullable', 'string', 'max:255'],
            'route_name' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:255', 'regex:/\A[a-zA-Z0-9 -]+\z/'],
            'main_menu' => ['nullable', 'integer'],
            'sort' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_hidden' => ['required', 'boolean'],
            'required_permission' => ['nullable', Rule::in(AccessCatalog::names()),
                Rule::exists('permissions', 'name')->where('guard_name', 'web')],
            'menu_heading' => ['nullable', 'string', 'max:255'],
        ]);

        $url = $data['url'] ?? '';
        if ($routeName = $data['route_name'] ?? null) {
            $route = Route::getRoutes()->getByName($routeName);
            if (! $route || ! in_array('GET', $route->methods(), true) || $route->parameterNames() || $route->getDomain()) {
                throw ValidationException::withMessages(['route_name' => 'Pilih rute halaman yang dapat dibuka tanpa parameter.']);
            }
            $url = $route->uri();
        }
        $url = trim($url, '/');
        if ($url !== '' && ! preg_match('~\A[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\z~', $url)) {
            throw ValidationException::withMessages(['url' => 'Gunakan path internal seperti /game/kategori-game.']);
        }
        $data['url'] = $url ?: '/';
        unset($data['route_name']);

        DB::transaction(function () use ($data, $menu) {
            $menus = Navigation::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $parents = $menus->pluck('main_menu', 'id');
            $id = $menu?->id ?? 0;
            if ($menu) {
                abort_unless($menus->has($id), 404);
            }
            $parents[$id] = $data['main_menu'] ?? null;
            $this->validateParents($parents, 'main_menu');

            $entry = $menu ? $menus->get($id) : new Navigation();
            $entry->fill($data)->save();
            $this->audit($entry, $menu ? 'Menu diperbarui' : 'Menu ditambahkan');
        }, 3);
    }

    private function audit(Navigation $entry, string $description): void
    {
        activity('akses')->performedOn($entry)->withProperties($entry->only([
            'name', 'url', 'main_menu', 'sort', 'is_hidden', 'required_permission',
        ]))->log($description);
    }

    private function validateParents(Collection $parents, string $field): void
    {
        foreach ($parents as $id => $parent) {
            if ($parent !== null && ((int) $parent === $id || ! $parents->has($parent) || $parents[$parent] !== null)) {
                throw ValidationException::withMessages([$field => 'Induk harus berupa menu tingkat atas. Menu tidak dapat menjadi induk bagi dirinya sendiri atau membentuk siklus.']);
            }
        }
    }
}
