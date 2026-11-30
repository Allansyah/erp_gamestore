<?php

namespace Database\Seeders;

use App\Models\User;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seeder ini berisi DATA PALSU (akun game, produk, admin bawaan) — hanya untuk lokal/dev.
        // Server baru: pakai `php artisan store:install --email=...` (lihat docs/04_DEPLOYMENT.md).
        if (app()->environment('production')) {
            throw new \RuntimeException('db:seed diblokir di production (berisi data palsu). Gunakan: php artisan store:install --email=...');
        }


        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            NavigationSeeder::class,
            UserRolePermissionSeeder::class,
            KategoriProdukSeeder::class,
            ProdukSeeder::class,
            KategoriGameSeeder::class,
            KategoriAkunSeeder::class,
            ServerGameSeeder::class,
            CharacterSeeder::class,
            MasterSimpanSeeder::class,
            AkunGameSeeder::class,  // <-- HARUS ADA INI

            // ServerGameSeeder::class,
            // KategoriAkunSeeder::class,
            // MasterCharacterSeeder::class,
            // MasterSimpanSeeder::class,
            // GameCategorySeeder::class,
            // GameSeeder::class,
            // GameProductSeeder::class,
        ]);
    }
}
