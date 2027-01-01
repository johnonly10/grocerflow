<?php

use App\Enums\Role;
use App\Models\Inventory\InventoryMovement;
use App\Models\Loyalty\LoyaltyAccount;
use App\Models\Product\Product;
use App\Models\Sales\CashierShift;
use App\Models\Sales\Payment;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Services\Cashier\ShiftService;
use App\Services\Customer\LoyaltyService;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->cashier = userWithRole(Role::Cashier);
    $this->actingAs($this->cashier);
});

function checkout(array $items, string $expectedTotal, array $overrides = [])
{
    return test()->postJson(route('cashier.pos.checkout'), [...[
        'request_key' => (string) Str::uuid(),
        'items' => collect($items)->map(fn ($quantity, $id) => ['product_id' => $id, 'quantity' => $quantity])->values()->all(),
        'expected_total' => $expectedTotal,
        'payment_method' => 'cash',
        'amount_tendered' => '1000.00',
    ], ...$overrides]);
}

it('records the sale, payment, stock, shift totals and points together', function () {
    app(ShiftService::class)->open($this->cashier, '500.00');
    $product = Product::factory()->withStock(10)->create(['selling_price' => '110.55', 'cost_price' => '80.00']);
    $member = app(LoyaltyService::class)->enroll(User::factory()->create());

    checkout([$product->id => 3], '331.65', ['member_number' => $member->member_number])->assertCreated();

    $sale = Sale::with('items')->sole();
    expect($sale->total_amount)->toBe('331.65')
        ->and($sale->change_amount)->toBe('668.35')
        ->and($sale->customer_id)->toBe($member->user_id)
        ->and($sale->items->sole()->unit_cost)->toBe('80.00')
        ->and(Payment::sole()->amount)->toBe('331.65')
        ->and($product->fresh()->stock->quantity_on_hand)->toBe(7)
        ->and(InventoryMovement::sole()->quantity_change)->toBe(-3)
        ->and(CashierShift::sole()->expected_cash)->toBe('831.65')
        ->and(LoyaltyAccount::sole()->points_balance)->toBe(3)
        ->and($member->loyaltyAccount->transactions()->sole()->balance_after)->toBe(3);
});

it('keeps card sales out of the expected cash and needs a reference', function () {
    app(ShiftService::class)->open($this->cashier, '500.00');
    $product = Product::factory()->withStock(10)->create();

    checkout([$product->id => 1], '15.00', ['payment_method' => 'card', 'amount_tendered' => null])->assertJsonValidationErrors('provider_reference');
    checkout([$product->id => 1], '15.00', ['payment_method' => 'card', 'amount_tendered' => null, 'provider_reference' => 'TX-9'])->assertCreated();

    expect(CashierShift::sole()->only(['expected_cash', 'non_cash_sales']))->toBe(['expected_cash' => '500.00', 'non_cash_sales' => '15.00']);
});

it('records nothing when one item has too little stock', function () {
    app(ShiftService::class)->open($this->cashier, '0');
    $plenty = Product::factory()->withStock(10)->create();
    $scarce = Product::factory()->withStock(1)->create(['name' => 'Scarce item']);

    checkout([$plenty->id => 1, $scarce->id => 2], '45.00')->assertUnprocessable()->assertJson(['message' => 'Not enough stock for Scarce item. Available: 1.']);

    expect(Sale::count())->toBe(0)->and(Payment::count())->toBe(0)->and($plenty->fresh()->stock->quantity_on_hand)->toBe(10);
});

it('records a retried request only once', function () {
    app(ShiftService::class)->open($this->cashier, '0');
    $product = Product::factory()->withStock(10)->create();
    $key = (string) Str::uuid();

    $first = checkout([$product->id => 1], '15.00', ['request_key' => $key])->assertCreated();
    $second = checkout([$product->id => 1], '15.00', ['request_key' => $key])->assertCreated();

    expect($second->json('receipt_url'))->toBe($first->json('receipt_url'))->and(Sale::count())->toBe(1)->and($product->fresh()->stock->quantity_on_hand)->toBe(9);
});

it('refuses a sale that breaks a business rule', function (array $overrides, string $message) {
    app(ShiftService::class)->open($this->cashier, '0');
    $product = Product::factory()->withStock(10)->create();

    checkout([$product->id => 1], $overrides['expected_total'] ?? '15.00', $overrides)->assertUnprocessable()->assertJson(['message' => $message]);
    expect(Sale::count())->toBe(0);
})->with([
    'too little cash' => [['amount_tendered' => '14.99'], 'The cash received is less than the total.'],
    'price changed' => [['expected_total' => '14.00'], 'A price or discount changed while this cart was open. If the total stays the same, clear the cart and scan the items again.'],
    'unknown member' => [['member_number' => 'GF-NOPE'], 'No member has this number.'],
]);

it('refuses inactive products', function () {
    app(ShiftService::class)->open($this->cashier, '0');
    $product = Product::factory()->withStock(10)->create(['is_active' => false]);

    checkout([$product->id => 1], '15.00')->assertUnprocessable();
    expect(Sale::count())->toBe(0);
});

it('needs an open shift', function () {
    $product = Product::factory()->withStock(10)->create();

    $this->get(route('cashier.pos.index'))->assertRedirect(route('cashier.dashboard'));
    checkout([$product->id => 1], '15.00')->assertUnprocessable()->assertJson(['message' => 'Open a shift first.']);
});

it('finds products by name, SKU and exact barcode', function () {
    app(ShiftService::class)->open($this->cashier, '0');
    $product = Product::factory()->withStock(4)->create(['name' => 'Oat milk', 'sku' => 'OAT-1', 'barcode' => '4800001112223']);
    Product::factory()->create();

    $this->get(route('cashier.pos.index'))->assertOk();
    foreach (['oat', 'OAT-1', '4800001112223'] as $search) {
        $this->getJson(route('cashier.pos.products', ['search' => $search]))->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $product->id)->assertJsonPath('data.0.available', 4);
    }
});

it('shows a receipt only to the cashier who made the sale', function () {
    app(ShiftService::class)->open($this->cashier, '0');
    checkout([Product::factory()->withStock(5)->create()->id => 1], '15.00');
    $receipt = route('cashier.transactions.show', Sale::sole());

    $this->get($receipt)->assertOk()->assertSee(Sale::sole()->sale_number);
    $this->get(route('cashier.transactions.index'))->assertSee(Sale::sole()->sale_number);

    $this->actingAs(userWithRole(Role::Cashier));
    $this->get($receipt)->assertForbidden();
    $this->get(route('cashier.transactions.index'))->assertDontSee(Sale::sole()->sale_number);
});
