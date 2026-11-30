<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Support\AccessCatalog;
use Spatie\Permission\Models\Role;

class UserRolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Tanpa password default: pakai ADMIN_SEED_PASSWORD, atau digenerate acak (ditampilkan sekali)
        $plainPassword = env('ADMIN_SEED_PASSWORD') ?: Str::random(20);

        $default = [
            //'email_verified_at' => now(),
            'password' => Hash::make($plainPassword),
            //'remember_token' => Str::random(10),
        ];

        $admin = User::firstOrCreate(
            ['email' => 'administrator@gmail.com'],
            array_merge([
                'name' => 'administrator',
            ], $default)
        );

        if ($admin->wasRecentlyCreated && ! env('ADMIN_SEED_PASSWORD')) {
            $this->command?->warn("Password admin awal (simpan & segera ganti): {$plainPassword}");
        }

        Role::findOrCreate('Administrator', 'web');
        AccessCatalog::grantFullAccess();
        $admin->assignRole('Administrator');
    }
}
