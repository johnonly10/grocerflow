<?php

use App\Enums\Role;
use App\Models\Product\Product;
use App\Models\User;
use App\Services\Inventory\InventoryService;

it('saves settings and shows them on receipts', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])->put(route('super-admin.settings.update'), ['store_name' => 'Corner Shop', 'tax_rate' => '12', 'receipt_footer' => 'Thank you'])->assertSessionHasNoErrors();
    $this->put(route('super-admin.settings.update'), ['store_name' => 'x', 'tax_rate' => '101'])->assertSessionHasErrors('tax_rate');
    openShift($cashier = userWithRole(Role::Cashier));
    $sale = sell($cashier, [Product::factory()->withStock(5)->create()->id => 1], '15.00');

    $this->actingAs($cashier)->get(route('cashier.transactions.show', $sale))->assertSee('Corner Shop')->assertSee('Thank you')->assertSee('Tax included');
});

it('saves employment details and asks for all of them', function () {
    $user = userWithRole(Role::Cashier);
    $data = [...$user->only(['first_name', 'last_name', 'email']), 'roletype' => 'cashier', 'is_active' => 1];
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])->put(route('super-admin.users.update', $user), [...$data, 'job_title' => 'Head cashier'])->assertSessionHasErrors('employee_number');
    $this->put(route('super-admin.users.update', $user), [...$data, 'employee_number' => 'E1', 'job_title' => 'Head cashier', 'hire_date' => '2026-01-05'])->assertSessionHasNoErrors();

    expect($user->employeeProfile()->sole()->job_title)->toBe('Head cashier');
    $this->get(route('super-admin.users.edit', $user))->assertOk()->assertSee('Head cashier');
});

it('notifies approvers, and nobody can open another person\'s notification', function () {
    $owner = userWithRole(Role::SuperAdmin);
    $admin = userWithRole(Role::Admin);
    $product = Product::factory()->withStock(5)->create();
    app(InventoryService::class)->requestAdjustment($admin, ['product_id' => $product->id, 'adjustment_type' => 'correction', 'quantity_change' => 1, 'reason' => 'x']);
    $notification = $owner->notifications()->sole();
    expect(User::find($admin->id)->notifications()->count())->toBe(0);

    $this->actingAs($admin)->get(route('notifications.open', $notification->id))->assertNotFound();
    $this->actingAs($owner)->get(route('notifications.index'))->assertOk()->assertSee('requested a stock adjustment');
    $this->get(route('notifications.open', $notification->id))->assertRedirect(route('admin.inventory.adjustments.index'));
    expect($notification->fresh()->read_at)->not->toBeNull();
});
