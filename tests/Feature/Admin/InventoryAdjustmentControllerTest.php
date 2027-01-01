<?php

use App\Enums\Role;
use App\Models\Inventory\InventoryAdjustment;
use App\Models\Inventory\InventoryMovement;
use App\Models\Product\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;

function requestAdjustment(Product $product, int $change, ?User $requester = null): InventoryAdjustment
{
    return app(InventoryService::class)->requestAdjustment($requester ?? userWithRole(Role::Admin), [
        'product_id' => $product->id, 'adjustment_type' => 'count_correction', 'quantity_change' => $change, 'reason' => 'Recount',
    ]);
}

function decide(InventoryAdjustment $adjustment, string $decision)
{
    return test()->withSession(['auth.password_confirmed_at' => time()])
        ->patch(route('admin.inventory.adjustments.decide', $adjustment), ['decision' => $decision]);
}

it('does not change stock until the request is approved', function () {
    $product = Product::factory()->withStock(10)->create();

    $this->actingAs(userWithRole(Role::Admin))->post(route('admin.inventory.adjustments.store'), [
        'product_id' => $product->id, 'adjustment_type' => 'damage', 'quantity_change' => -3, 'reason' => 'Broken jars',
    ])->assertRedirect();
    expect($product->fresh()->stock->quantity_on_hand)->toBe(10);

    $this->actingAs(userWithRole(Role::SuperAdmin));
    decide(InventoryAdjustment::sole(), 'approve')->assertSessionHas('success');

    expect($product->fresh()->stock->quantity_on_hand)->toBe(7)
        ->and(InventoryMovement::sole()->only(['quantity_change', 'balance_after']))->toBe(['quantity_change' => -3, 'balance_after' => 7]);
});

it('leaves stock alone when rejected, and refuses a second decision', function () {
    $product = Product::factory()->withStock(10)->create();
    $adjustment = requestAdjustment($product, 5);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    decide($adjustment, 'reject')->assertSessionHas('success');
    decide($adjustment, 'approve')->assertSessionHas('error', 'This request has already been decided.');

    expect($product->fresh()->stock->quantity_on_hand)->toBe(10)->and(InventoryMovement::count())->toBe(0);
});

it('never lets stock go below zero', function () {
    $product = Product::factory()->withStock(2)->create();
    $adjustment = requestAdjustment($product, -3);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    decide($adjustment, 'approve')->assertSessionHas('error');

    expect($product->fresh()->stock->quantity_on_hand)->toBe(2)->and($adjustment->fresh()->status)->toBe('pending');
});

it('refuses a decision by the person who made the request', function () {
    $superAdmin = userWithRole(Role::SuperAdmin);
    $adjustment = requestAdjustment(Product::factory()->create(), 5, $superAdmin);
    $this->actingAs($superAdmin);

    decide($adjustment, 'approve')->assertSessionHas('error');
    expect($adjustment->fresh()->status)->toBe('pending');
});

it('needs the approval permission and a confirmed password', function () {
    $adjustment = requestAdjustment(Product::factory()->create(), 5);

    $this->actingAs(userWithRole(Role::Admin));
    decide($adjustment, 'approve')->assertForbidden();

    $this->flushSession();
    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->patch(route('admin.inventory.adjustments.decide', $adjustment), ['decision' => 'approve'])
        ->assertRedirect(route('password.confirm'));
    expect($adjustment->fresh()->status)->toBe('pending');
});
