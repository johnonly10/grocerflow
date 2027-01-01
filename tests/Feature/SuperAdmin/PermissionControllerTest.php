<?php

use App\Enums\Role;
use App\Models\Shared\AuditLog;
use App\Models\Shared\RolePermission;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

it('saves permissions, and ignores ones a role may not hold', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('super-admin.permissions.update'), ['permissions' => ['admin' => ['view-products', 'manage-prices', 'update-users'], 'customer' => ['use-pos']]])
        ->assertRedirect();

    expect(RolePermission::orderBy('permission')->pluck('permission')->all())->toBe(['manage-prices', 'view-products'])
        ->and(AuditLog::sole()->action)->toBe('permissions.updated');
    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.products.index'))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('customer.membership.index'))->assertForbidden();
});

it('keeps saved permissions when the seeder runs again', function () {
    RolePermission::where('permission', 'use-pos')->delete();
    $this->seed(RolePermissionSeeder::class);

    expect(RolePermission::where('permission', 'use-pos')->exists())->toBeFalse();
});
