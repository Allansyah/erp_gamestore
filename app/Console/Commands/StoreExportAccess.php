<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Simpan "cetakan" struktur akses (izin, role + izinnya, menu admin) dari database saat ini
 * ke database/data/access.json. TIDAK mengambil data pengguna, transaksi, atau produk.
 * Dipakai oleh `store:install` untuk memasang struktur yang sama di server baru.
 */
class StoreExportAccess extends Command
{
    protected $signature = 'store:export-access {--path=database/data/access.json}';

    protected $description = 'Ekspor struktur role, izin & menu admin ke file JSON (tanpa data pengguna)';

    public function handle(): int
    {
        $permissions = DB::table('permissions')->where('guard_name', 'web')->orderBy('name')->pluck('name')->all();

        $roles = [];
        foreach (DB::table('roles')->where('guard_name', 'web')->orderBy('id')->get() as $role) {
            $roles[$role->name] = DB::table('role_has_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                ->where('rp.role_id', $role->id)->orderBy('p.name')->pluck('p.name')->all();
        }

        $navs = DB::table('navigations')->orderByRaw('main_menu is not null')->orderBy('sort')->orderBy('id')->get();
        $byId = $navs->keyBy('id');
        $navigations = $navs->map(fn ($n) => [
            'name' => $n->name,
            'url' => $n->url,
            'icon' => $n->icon,
            'sort' => (int) $n->sort,
            'menu_heading' => $n->menu_heading,
            'parent' => $n->main_menu && $byId->has($n->main_menu)
                ? ['name' => $byId[$n->main_menu]->name, 'url' => $byId[$n->main_menu]->url] : null,
        ])->values()->all();

        $path = base_path($this->option('path'));
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode(compact('permissions', 'roles', 'navigations'), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

        $this->info(sprintf('Tersimpan: %d izin, %d role, %d menu → %s', count($permissions), count($roles), count($navigations), $this->option('path')));

        return self::SUCCESS;
    }
}
