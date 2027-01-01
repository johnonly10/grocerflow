<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\Product\Product;
use App\Models\Shared\AuditLog;
use App\Models\Shared\RolePermission;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherClaim;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;

function wholesaleProduct(array $overrides = []): Product
{
    return Product::factory()->withStock(500)->create(['selling_price' => '100.00', 'wholesale_price' => '90.00', 'wholesale_min_quantity' => 10, ...$overrides]);
}

const LOLA = ['special_discount' => ['type' => 'senior', 'id_number' => 'OSCA-1', 'holder_name' => 'Lola Sample']];

it('saves and clears a wholesale price, and records it in the audit log', function () {
    $product = wholesaleProduct(['wholesale_price' => null, 'wholesale_min_quantity' => null]);
    $this->actingAs(userWithRole(Role::SuperAdmin));

    $this->put(route('admin.products.wholesale.update', $product), ['wholesale_price' => '88.50', 'wholesale_min_quantity' => '12'])->assertSessionHas('success');
    expect($product->fresh()->only(['wholesale_price', 'wholesale_min_quantity']))->toBe(['wholesale_price' => '88.50', 'wholesale_min_quantity' => 12])
        ->and(AuditLog::sole()->new_values)->toMatchArray(['wholesale_price' => '88.50', 'wholesale_min_quantity' => 12]);
    $this->get(route('admin.products.wholesale.index'))->assertOk()->assertSee('88.50');

    $this->put(route('admin.products.wholesale.update', $product), ['wholesale_price' => '', 'wholesale_min_quantity' => ''])->assertSessionHas('success');
    expect($product->fresh()->wholesale_price)->toBeNull()->and($product->fresh()->wholesale_min_quantity)->toBeNull();
});

it('refuses a wholesale price that is incomplete or not below the selling price', function (array $data, string $field) {
    $product = wholesaleProduct();

    $this->actingAs(userWithRole(Role::SuperAdmin))->put(route('admin.products.wholesale.update', $product), $data)->assertSessionHasErrors($field);
    expect($product->fresh()->wholesale_price)->toBe('90.00');
})->with([
    'no quantity' => [['wholesale_price' => '80', 'wholesale_min_quantity' => ''], 'wholesale_min_quantity'],
    'no price' => [['wholesale_price' => '', 'wholesale_min_quantity' => '5'], 'wholesale_price'],
    'same as selling price' => [['wholesale_price' => '100', 'wholesale_min_quantity' => '5'], 'wholesale_price'],
    'quantity of one' => [['wholesale_price' => '80', 'wholesale_min_quantity' => '1'], 'wholesale_min_quantity'],
    'fields missing' => [[], 'wholesale_price'],
]);

it('needs the price permission', function () {
    $product = wholesaleProduct();
    $admin = userWithRole(Role::Admin);
    $data = ['wholesale_price' => '80', 'wholesale_min_quantity' => '5'];

    $this->actingAs($admin)->put(route('admin.products.wholesale.update', $product), $data)->assertForbidden();
    RolePermission::create(['role' => Role::Admin->value, 'permission' => Permission::ManagePrices->value]);
    $this->actingAs($admin->fresh())->put(route('admin.products.wholesale.update', $product), $data)->assertSessionHas('success');
});

it('charges the wholesale price from the set quantity', function (int $quantity, string $total, string $unitPrice) {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier);

    $sale = sell($cashier, [wholesaleProduct()->id => $quantity], $total);

    expect($sale->total_amount)->toBe($total)->and($sale->items()->sole()->unit_price)->toBe($unitPrice);
})->with(['below it' => [9, '900.00', '100.00'], 'at it' => [10, '900.00', '90.00']]);

it('marks wholesale goods on the receipt, also after the product changes', function () {
    $this->actingAs($cashier = userWithRole(Role::Cashier));
    openShift($cashier);
    $product = wholesaleProduct();
    $regular = sell($cashier, [$product->id => 9], '900.00');
    $wholesale = sell($cashier, [$product->id => 10], '900.00');
    $product->update(['wholesale_price' => null, 'wholesale_min_quantity' => null]);

    $this->get(route('cashier.transactions.show', $wholesale))->assertOk()->assertSee('Wholesale price');
    $this->get(route('cashier.transactions.show', $regular))->assertOk()->assertDontSee('Wholesale price');
});

it('never charges a wholesale price above a lowered selling price', function () {
    expect(wholesaleProduct(['selling_price' => '85.00'])->unitPrice(10))->toBe('85.00');
});

it('takes the senior discount off the regular price, and only when it saves more than wholesale', function () {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier);
    $cheap = wholesaleProduct(['is_basic_good' => true]);
    $slight = wholesaleProduct(['is_basic_good' => true, 'wholesale_price' => '98.00']);
    $snack = wholesaleProduct();

    expect(fn () => sell($cashier, [$cheap->id => 10], '950.00', LOLA))->toThrow(BusinessRuleException::class, 'wholesale price already saves');

    // Slight: 1000 less 5%. The snack is not a basic good, so it keeps its wholesale price.
    $sale = sell($cashier, [$slight->id => 10, $snack->id => 10], '1850.00', LOLA);
    expect($sale->only(['subtotal', 'discount_total']))->toBe(['subtotal' => '1900.00', 'discount_total' => '50.00'])
        ->and($sale->items()->where('is_wholesale', true)->pluck('product_id')->all())->toBe([$snack->id]);
});

/** @return array{voucher_code: string} */
function claimedVoucher(array $overrides = []): array
{
    $voucher = Voucher::create(['code' => 'V', 'name' => 'Promo', 'discount_type' => 'fixed', 'discount_value' => '40', 'points_required' => 0, 'status' => 'active', ...$overrides]);

    return ['voucher_code' => app(VoucherService::class)->claim(app(LoyaltyService::class)->enroll(userWithRole(Role::Customer)), $voucher)->code()];
}

it('refuses a voucher when everything is at the wholesale price, and keeps the voucher', function () {
    $this->actingAs($cashier = userWithRole(Role::Cashier));
    openShift($cashier);
    $product = wholesaleProduct();
    $code = claimedVoucher();

    $this->postJson(route('cashier.pos.discount'), ['items' => [['product_id' => $product->id, 'quantity' => 10]], ...$code])
        ->assertStatus(422)->assertJsonPath('message', 'Vouchers cannot be used on wholesale prices. Clear the voucher code to continue.');
    expect(fn () => sell($cashier, [$product->id => 10], '860.00', $code))->toThrow(BusinessRuleException::class, 'Vouchers cannot be used')
        ->and(VoucherClaim::sole()->status)->toBe('claimed')
        ->and(sell($cashier, [$product->id => 9], '860.00', $code)->discount_total)->toBe('40.00');
});

it('takes a voucher off the regular-priced goods only', function (array $voucher, string $discount) {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier);
    $wholesale = wholesaleProduct();
    $regular = wholesaleProduct(['selling_price' => '30.00', 'wholesale_price' => null]);

    $sale = sell($cashier, [$wholesale->id => 10, $regular->id => 1], bcsub('930.00', $discount, 2), claimedVoucher($voucher));

    expect($sale->discount_total)->toBe($discount)
        ->and($sale->items()->where('product_id', $wholesale->id)->sole()->discount_amount)->toBe('0.00')
        ->and($sale->items()->where('product_id', $regular->id)->sole()->discount_amount)->toBe($discount);
})->with(['percent' => [['discount_type' => 'percent', 'discount_value' => '10'], '3.00'], 'fixed, at most their price' => [[], '30.00']]);

it('does not count wholesale goods toward the minimum purchase', function () {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier);
    $regular = wholesaleProduct(['selling_price' => '30.00', 'wholesale_price' => null]);

    expect(fn () => sell($cashier, [wholesaleProduct()->id => 10, $regular->id => 1], '900.00', claimedVoucher(['minimum_spend' => 200])))
        ->toThrow(BusinessRuleException::class, 'Goods at the wholesale price do not count');
});

it('tells the till about wholesale prices', function () {
    wholesaleProduct();
    wholesaleProduct(['selling_price' => '85.00', 'name' => 'Zzz']);

    $this->actingAs(userWithRole(Role::Cashier))->getJson(route('cashier.pos.products'))
        ->assertJsonPath('data.0.wholesale_price', '90.00')->assertJsonPath('data.0.wholesale_min_quantity', 10)->assertJsonPath('data.1.wholesale_price', null);
});
