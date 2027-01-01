<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Product\Product;
use App\Models\Shared\AuditLog;
use App\Models\Shared\RolePermission;

function productData(array $overrides = []): array
{
    return [...[
        'name' => 'Brown rice', 'sku' => 'RICE-1', 'unit_of_measure' => 'kg', 'minimum_stock' => 5,
        'cost_price' => '40.00', 'selling_price' => '55.50', 'is_active' => 1, 'is_featured' => 0,
    ], ...$overrides];
}

it('creates a product and records it in the audit log', function () {
    $this->actingAs(userWithRole(Role::Admin))->post(route('admin.products.store'), productData())->assertRedirect(route('admin.products.index'));

    expect(Product::sole()->selling_price)->toBe('55.50')
        ->and(AuditLog::sole()->action)->toBe('product.created');
});

it('validates a product', function () {
    Product::factory()->create(['sku' => 'TAKEN']);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.products.store'), productData(['name' => '', 'sku' => 'TAKEN', 'selling_price' => '-1', 'category_id' => 999]))
        ->assertSessionHasErrors(['name', 'sku', 'selling_price', 'category_id']);
});

it('ignores a new price from an admin without the price permission', function () {
    $product = Product::factory()->create(['selling_price' => '15.00']);

    $this->actingAs(userWithRole(Role::Admin))->put(route('admin.products.update', $product), productData(['selling_price' => '1.00']))->assertRedirect();

    expect($product->fresh()->name)->toBe('Brown rice')->and($product->fresh()->selling_price)->toBe('15.00');
});

it('changes the price once the permission is granted', function () {
    RolePermission::create(['role' => Role::Admin->value, 'permission' => Permission::ManagePrices->value]);
    $product = Product::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))->put(route('admin.products.update', $product), productData(['selling_price' => '20.00']))->assertRedirect();

    expect($product->fresh()->selling_price)->toBe('20.00');
});

it('lets only a holder of the archive permission archive a product', function () {
    $product = Product::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))->delete(route('admin.products.destroy', $product))->assertForbidden();
    $this->actingAs(userWithRole(Role::SuperAdmin))->delete(route('admin.products.destroy', $product))->assertRedirect();
    $this->assertSoftDeleted($product);
});

it('escapes product names', function () {
    Product::factory()->create(['name' => '<script>alert(1)</script>']);

    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.products.index'))->assertDontSee('<script>alert(1)</script>', false);
    $this->get(route('public.grocery'))->assertDontSee('<script>alert(1)</script>', false);
});

it('treats SQL in a search as text', function () {
    Product::factory()->create();

    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.products.index', ['search' => "' OR 1=1 --"]))->assertOk()->assertSee('No products found.');
});
