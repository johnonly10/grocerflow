<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Models\Shared\RolePermission;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /** Runs only on an empty table, so seeding again never undoes changes made on the permissions page. */
    public function run(): void
    {
        if (RolePermission::exists()) {
            return;
        }

        foreach (Permission::cases() as $permission) {
            if ($permission->assignableTo() && $permission->isGrantedByDefault()) {
                RolePermission::create(['role' => $permission->assignableTo()->value, 'permission' => $permission->value]);
            }
        }
    }
}
