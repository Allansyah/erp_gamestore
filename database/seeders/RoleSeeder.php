<?php

namespace Database\Seeders;

use App\Support\AccessCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (AccessCatalog::FULL_ACCESS_ROLES as $name) {
            Role::findOrCreate($name, 'web');
        }

        Role::findOrCreate('Customer', 'web');
        Role::findOrCreate('Joki', 'web')->syncPermissions(Permission::where('guard_name', 'web')
            ->whereIn('name', ['read joki', 'read joki/orders'])->get());
        AccessCatalog::grantFullAccess();
    }
}
