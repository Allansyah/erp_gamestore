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

        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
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
