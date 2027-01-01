<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\Product\Product;
use App\Models\Sales\Sale;
use App\Models\Sales\TransactionAuthorization;
use App\Models\Shared\RolePermission;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherClaim;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;
use App\Services\Shared\SettingService;

beforeEach(function () {
    $this->customer = userWithRole(Role::Customer);
    $this->profile = app(LoyaltyService::class)->enroll($this->customer);
    $this->profile->loyaltyAccount()->update(['points_balance' => 100]);
    $this->cashier = userWithRole(Role::Cashier);
    $this->voucher = Voucher::create(['code' => 'TEST', 'name' => 'Save 50', 'discount_type' => 'fixed', 'discount_value' => '50', 'points_required' => 60, 'total_quantity' => 5, 'remaining_quantity' => 5, 'status' => 'active']);
    $this->product = Product::factory()->withStock(50)->create(['selling_price' => '33.00']);
    $this->other = Product::factory()->withStock(50)->create(['selling_price' => '34.00']);
});

it('claims a voucher for points and never stores the code', function () {
    $this->actingAs($this->customer)->post(route('customer.vouchers.claim', $this->voucher))->assertSessionHas('success');
    $claim = VoucherClaim::sole();

    expect($this->profile->loyaltyAccount()->value('points_balance'))->toBe(40)->and($this->voucher->fresh()->remaining_quantity)->toBe(4)->and($claim->getRawOriginal('voucher_token_hash'))->not->toBe($claim->code());
    $this->get(route('customer.vouchers.index'))->assertSee($claim->code());

    $this->post(route('customer.vouchers.claim', $this->voucher))->assertSessionHas('error');
    expect(VoucherClaim::count())->toBe(1)->and($this->profile->loyaltyAccount()->value('points_balance'))->toBe(40);
});

it('respects the limit per member, the stock and the status', function (array $change) {
    $this->voucher->update(['points_required' => 0, ...$change]);
    $this->actingAs($this->customer)->post(route('customer.vouchers.claim', $this->voucher));
    $this->post(route('customer.vouchers.claim', $this->voucher))->assertSessionHas('error');
})->with(['member limit' => [['per_customer_limit' => 1]], 'sold out' => [['remaining_quantity' => 1]], 'inactive' => [['status' => 'inactive']], 'expired' => [['expires_at' => '2020-01-01']]]);

it('takes the discount off once, spreads it over the lines and includes tax', function () {
    app(SettingService::class)->save(['tax_rate' => '12']);
    $claim = app(VoucherService::class)->claim($this->profile, $this->voucher);
    openShift($this->cashier);
    $this->actingAs($this->cashier)->postJson(route('cashier.pos.discount'), ['items' => [['product_id' => $this->product->id, 'quantity' => 2], ['product_id' => $this->other->id, 'quantity' => 1]], 'voucher_code' => $claim->code()])->assertOk()->assertJson(['discount' => '50.00']);

    $this->postJson(route('cashier.pos.checkout'), [
        'request_key' => (string) Str::uuid(), 'items' => [['product_id' => $this->product->id, 'quantity' => 2], ['product_id' => $this->other->id, 'quantity' => 1]],
        'expected_total' => '50.00', 'payment_method' => 'cash', 'amount_tendered' => '50', 'voucher_code' => $claim->code(),
    ])->assertSuccessful();
    $sale = Sale::with('items')->sole();

    expect($sale->only(['subtotal', 'discount_total', 'total_amount', 'tax_total']))->toBe(['subtotal' => '100.00', 'discount_total' => '50.00', 'total_amount' => '50.00', 'tax_total' => '5.36'])
        ->and($sale->customer_id)->toBe($this->customer->id)
        ->and($sale->items->pluck('line_total')->all())->toBe(['33.00', '17.00'])
        ->and($claim->fresh()->status)->toBe('redeemed');
    expect(fn () => sell($this->cashier, [$this->product->id => 2], '16.00', ['voucher_code' => $claim->code()]))->toThrow(BusinessRuleException::class);

    // A void gives the voucher back.
    $this->post(route('cashier.transactions.void', $sale), ['reason' => 'Mistake']);
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.authorizations.decide', TransactionAuthorization::sole()), ['decision' => 'approve'])->assertSessionHas('success');
    expect($claim->fresh()->isUsable())->toBeTrue()->and(stockOf($this->product))->toBe(50);
});

it('refuses a voucher below the minimum purchase, for another member, or when unknown', function () {
    $this->voucher->update(['minimum_spend' => '60']);
    $claim = app(VoucherService::class)->claim($this->profile, $this->voucher);
    $stranger = app(LoyaltyService::class)->enroll(userWithRole(Role::Customer));
    openShift($this->cashier);

    expect(fn () => sell($this->cashier, [$this->product->id => 1], '0.00', ['voucher_code' => $claim->code()]))->toThrow(BusinessRuleException::class, 'at least')
        ->and(fn () => sell($this->cashier, [$this->product->id => 2], '16.00', ['voucher_code' => $claim->code(), 'member_number' => $stranger->member_number]))->toThrow(BusinessRuleException::class, 'another member')
        ->and(fn () => sell($this->cashier, [$this->product->id => 2], '16.00', ['voucher_code' => 'VNOPE']))->toThrow(BusinessRuleException::class, 'not valid');
});

it('never discounts below zero', function () {
    $claim = app(VoucherService::class)->claim($this->profile, $this->voucher);
    openShift($this->cashier);

    expect(sell($this->cashier, [$this->product->id => 1], '0.00', ['voucher_code' => $claim->code()])->total_amount)->toBe('0.00');
});

it('keeps the discount fixed after a claim and limits percent to 100', function () {
    $admin = userWithRole(Role::Admin);
    $data = [...$this->voucher->only(['code', 'name', 'discount_type', 'points_required', 'total_quantity', 'status']), 'discount_value' => '75', 'minimum_spend' => '0'];
    $this->actingAs($admin)->put(route('admin.vouchers.update', $this->voucher), $data)->assertForbidden();
    RolePermission::create(['role' => 'admin', 'permission' => Permission::ManageVouchers->value]);
    $admin = $admin->fresh();

    $this->actingAs($admin)->put(route('admin.vouchers.update', $this->voucher), [...$data, 'discount_type' => 'percent', 'discount_value' => '101'])->assertSessionHasErrors('discount_value');
    app(VoucherService::class)->claim($this->profile, $this->voucher);
    $this->put(route('admin.vouchers.update', $this->voucher), $data)->assertSessionHas('error');
    $this->put(route('admin.vouchers.update', $this->voucher), [...$data, 'discount_value' => '50', 'total_quantity' => 3])->assertSessionHas('success');

    expect($this->voucher->fresh()->only(['discount_value', 'remaining_quantity']))->toBe(['discount_value' => '50.00', 'remaining_quantity' => 2]);
});
