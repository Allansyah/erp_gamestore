<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pemasangan SERVER BARU (database kosong setelah `php artisan migrate`):
 * - memasang role, izin & menu admin dari database/data/access.json (hasil `store:export-access`)
 * - membuat SATU akun owner (Superuser) dengan password acak kuat yang ditampilkan sekali.
 * Tidak membuat data palsu (akun game, produk, akun admin bawaan). Menolak berjalan bila sudah ada user.
 */
class StoreInstall extends Command
{
    protected $signature = 'store:install
        {--email= : Email akun owner (wajib)}
        {--name=Owner : Nama akun owner}
        {--path=database/data/access.json : File struktur akses}';

    protected $description = 'Pasang struktur akses + akun owner di server baru (tanpa data palsu)';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->error('Database sudah berisi pengguna. Perintah ini hanya untuk server BARU (database kosong). Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->option('email')));
        $name = trim((string) $this->option('name')) ?: 'Owner';
        $validator = Validator::make(compact('email', 'name'), [
            'email' => ['required', 'email', 'max:255', 'not_regex:/[\r\n]/'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            $this->error('Isian tidak valid: ' . $validator->errors()->first() . ' Contoh: php artisan store:install --email=owner@domain.com --name="Nama Owner"');

            return self::FAILURE;
        }

        $path = base_path($this->option('path'));
        $access = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (! is_array($access) || empty($access['permissions']) || empty($access['roles'])) {
            $this->error('File struktur akses tidak ditemukan/tidak valid: ' . $this->option('path'));

            return self::FAILURE;
        }

        $password = Str::password(20);

        DB::transaction(function () use ($access, $email, $name, $password) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            foreach ($access['permissions'] as $permission) {
                Permission::findOrCreate($permission, 'web');
            }
            foreach ($access['roles'] as $roleName => $permissions) {
                Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
            }

            // Menu: induk dulu, lalu anak. Dicocokkan per (nama, url, induk) agar tidak dobel dengan menu dari migration.
            $navigations = collect($access['navigations'] ?? []);
            foreach ([$navigations->whereNull('parent'), $navigations->whereNotNull('parent')] as $group) {
                foreach ($group as $nav) {
                    $parentId = null;
                    if ($nav['parent']) {
                        $parentId = DB::table('navigations')->whereNull('main_menu')
                            ->where('name', $nav['parent']['name'])->where('url', $nav['parent']['url'])->value('id');
                    }
                    $match = DB::table('navigations')->where('name', $nav['name'])->where('url', $nav['url'])
                        ->where(fn ($q) => $parentId ? $q->where('main_menu', $parentId) : $q->whereNull('main_menu'));
                    $values = ['icon' => $nav['icon'], 'sort' => $nav['sort'], 'menu_heading' => $nav['menu_heading'], 'updated_at' => now()];

                    if ($match->exists()) {
                        $match->update($values);
                    } else {
                        DB::table('navigations')->insert($values + [
                            'name' => $nav['name'], 'url' => $nav['url'], 'main_menu' => $parentId, 'created_at' => now(),
                        ]);
                    }
                }
            }

            $owner = new User();
            $owner->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'status' => 'active',
            ])->save();
            $owner->assignRole('Superuser');

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $this->info('Struktur akses terpasang: ' . count($access['permissions']) . ' izin, ' . count($access['roles']) . ' role, '
            . count($access['navigations'] ?? []) . ' menu.');
        $this->info("Akun owner (Superuser) dibuat: {$email}");
        $this->warn('Password sementara (HANYA ditampilkan sekali, simpan di tempat aman lalu GANTI setelah login pertama):');
        $this->line($password);

        return self::SUCCESS;
    }
}
