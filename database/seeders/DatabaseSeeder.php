<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolePermissionSeeder::class, LoyaltySeeder::class]);

        // Demo accounts share a known password, so they must never reach a real environment.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
