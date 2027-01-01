<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Shared\RolePermission;
use Illuminate\Support\Facades\Route;

/** Every named GET page without parameters, grouped by the area in its name. */
function areaPages(string $area): array
{
    return collect(Route::getRoutes()->getRoutesByName())
        ->filter(fn ($route, $name) => str_starts_with($name, "{$area}.") && in_array('GET', $route->methods(), true) && $route->parameterNames() === [])
        ->keys()->all();
}

const ALLOWED_AREAS = [
    'super_admin' => ['super-admin', 'admin', 'it'],
    'admin' => ['admin'],
    'IT' => ['it'],
    'cashier' => ['cashier'],
    'customer' => ['customer'],
];

/** Pages behind permissions that stay with Super Admin until they are granted. */
const OFF_BY_DEFAULT = [
    'admin' => ['admin.authorizations.index', 'admin.loyalty.edit', 'admin.products.wholesale.index', 'admin.vouchers.create'],
];

it('sends guests to sign-in from every role area', function (Role $role) {
    foreach (areaPages($role->area()) as $page) {
        $this->get(route($page))->assertRedirect(route('login'));
    }
})->with(Role::cases());

it('keeps each role out of the other areas', function (Role $role) {
    $this->actingAs(userWithRole($role));

    foreach (Role::cases() as $other) {
        if (! in_array($other->area(), ALLOWED_AREAS[$role->value], true)) {
            foreach (areaPages($other->area()) as $page) {
                $this->get(route($page))->assertForbidden();
            }
        }
    }
})->with(Role::cases());

it('renders every page a role may open', function (Role $role) {
    $this->actingAs(userWithRole($role))->withSession(['auth.password_confirmed_at' => time()]);

    foreach ([...ALLOWED_AREAS[$role->value], 'support'] as $area) {
        // The point of sale redirects until a shift is open; PosControllerTest covers it.
        foreach (array_diff(areaPages($area), ['cashier.pos.index']) as $page) {
            expect($this->get(route($page))->status())->toBe(in_array($page, OFF_BY_DEFAULT[$role->value] ?? [], true) ? 403 : 200, $page);
        }
    }
})->with(Role::cases());

it('removes access when a permission is revoked', function () {
    RolePermission::where('permission', Permission::ViewProducts->value)->delete();

    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.products.index'))->assertForbidden();
});

test('only Super Admin holds permissions that are not assignable', function () {
    $superAdmin = userWithRole(Role::SuperAdmin);
    $admin = userWithRole(Role::Admin);

    foreach (Permission::cases() as $permission) {
        expect($superAdmin->can($permission->value))->toBeTrue();
        if ($permission->assignableTo() === null) {
            expect($admin->can($permission->value))->toBeFalse();
        }
    }
});
