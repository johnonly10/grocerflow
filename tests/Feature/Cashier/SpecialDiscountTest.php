<?php

use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\Product\Product;
use App\Models\Sales\SaleSpecialDiscount;
use App\Models\Sales\TransactionAuthorization;
use App\Models\Voucher\Voucher;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;
use App\Services\Shared\SettingService;

beforeEach(function () {
    $this->travelTo(now()->startOfWeek()->addDay()->setTime(10, 0));
    $this->cashier = userWithRole(Role::Cashier);
    $this->shift = openShift($this->cashier, '5000');
    $this->rice = Product::factory()->withStock(500)->create(['selling_price' => '100.00', 'is_basic_good' => true]);
    $this->candy = Product::factory()->withStock(500)->create(['selling_price' => '50.00']);
});

/** @param array<string, string> $extra */
function senior(array $extra = []): array
{
    return ['special_discount' => ['type' => 'senior', 'id_number' => 'OSCA-123', 'holder_name' => 'Lola Sample', ...$extra]];
}

it('takes 5% off basic goods only and keeps VAT on what is paid', function () {
    app(SettingService::class)->save(['tax_rate' => '12']);
    $payload = ['items' => [['product_id' => $this->candy->id, 'quantity' => 2], ['product_id' => $this->rice->id, 'quantity' => 4]], ...senior()];
    $this->actingAs($this->cashier)->postJson(route('cashier.pos.discount'), $payload)->assertOk()->assertJson(['name' => 'Senior citizen discount', 'discount' => '20.00']);

    $sale = sell($this->cashier, [$this->rice->id => 4, $this->candy->id => 2], '480.00', senior());

    expect($sale->only(['subtotal', 'discount_total', 'total_amount', 'tax_total']))->toBe(['subtotal' => '500.00', 'discount_total' => '20.00', 'total_amount' => '480.00', 'tax_total' => '51.43'])
        ->and($sale->items()->where('product_id', $this->candy->id)->value('discount_amount'))->toEqual(0);
    $this->get(route('cashier.transactions.show', $sale))->assertOk()->assertSee('Lola Sample')->assertSee('OSCA123')->assertSee('Signature');
    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.sales.special-discounts'))->assertOk()->assertSee('Lola Sample');
});

it('stops at 125 pesos a week per ID, however the ID is typed, and starts again on Monday', function () {
    sell($this->cashier, [$this->rice->id => 20], '1900.00', senior());
    sell($this->cashier, [$this->rice->id => 10], '975.00', senior(['id_number' => 'osca 123']));
    expect(SaleSpecialDiscount::orderBy('id')->pluck('discount_amount')->all())->toBe(['100.00', '25.00']);

    expect(fn () => sell($this->cashier, [$this->rice->id => 1], '100.00', senior()))->toThrow(BusinessRuleException::class, 'no discount left');
    sell($this->cashier, [$this->rice->id => 1], '95.00', senior(['id_number' => 'OTHER-9']));

    $this->travelTo(now()->addWeek()->startOfWeek());
    expect(sell($this->cashier, [$this->rice->id => 1], '95.00', senior())->discount_total)->toBe('5.00');
});

it('counts the discount already used at other stores', function () {
    expect(sell($this->cashier, [$this->rice->id => 10], '995.00', senior(['used_elsewhere' => '120']))->discount_total)->toBe('5.00');
});

it('gives the allowance back after a void and after a refund', function () {
    $voided = sell($this->cashier, [$this->rice->id => 25], '2375.00', senior());
    $this->actingAs($this->cashier)->post(route('cashier.transactions.void', $voided), ['reason' => 'x']);
    $approve = fn () => $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.authorizations.decide', TransactionAuthorization::latest('id')->first()), ['decision' => 'approve'])->assertSessionHas('success');
    $approve();

    $sale = sell($this->cashier, [$this->rice->id => 25], '2375.00', senior());
    $this->actingAs($this->cashier)->post(route('cashier.transactions.refund.store', $sale), ['reason' => 'x', 'items' => [$sale->items()->value('id') => ['quantity' => 5, 'disposition' => 'restock']]]);
    $approve();
    expect($sale->refunds()->value('refund_amount'))->toEqual(475);

    expect(sell($this->cashier, [$this->rice->id => 10], '975.00', senior())->discount_total)->toBe('25.00');
});

it('uses the higher of the voucher and the discount, never both', function (string $voucherValue, string $total, string $claimStatus, int $records) {
    $profile = app(LoyaltyService::class)->enroll(userWithRole(Role::Customer));
    $voucher = Voucher::create(['code' => 'V', 'name' => 'Promo', 'discount_type' => 'fixed', 'discount_value' => $voucherValue, 'points_required' => 0, 'status' => 'active']);
    $claim = app(VoucherService::class)->claim($profile, $voucher);

    $sale = sell($this->cashier, [$this->rice->id => 10], $total, [...senior(), 'voucher_code' => $claim->code()]);

    expect($sale->total_amount)->toBe($total)->and($claim->fresh()->status)->toBe($claimStatus)->and(SaleSpecialDiscount::count())->toBe($records);
})->with(['voucher is higher' => ['60', '940.00', 'redeemed', 0], 'discount is higher' => ['40', '950.00', 'claimed', 1]]);

it('refuses incomplete details and carts without basic goods', function () {
    $items = ['items' => [['product_id' => $this->candy->id, 'quantity' => 1]]];
    $this->actingAs($this->cashier);

    $this->postJson(route('cashier.pos.discount'), [...$items, ...senior()])->assertStatus(422)->assertJsonPath('message', 'Nothing in this cart qualifies for the senior citizen or PWD discount.');
    $this->postJson(route('cashier.pos.discount'), [...$items, ...senior(['id_number' => '--', 'holder_name' => ''])])->assertJsonValidationErrors(['special_discount.id_number', 'special_discount.holder_name']);
    $this->postJson(route('cashier.pos.discount'), [...$items, ...senior(['type' => 'vip', 'used_elsewhere' => '-5'])])->assertJsonValidationErrors(['special_discount.type', 'special_discount.used_elsewhere']);
});

it('follows a changed rate and limit', function () {
    app(SettingService::class)->save(['special_discount_rate' => '10', 'special_discount_weekly_limit' => '30']);

    expect(sell($this->cashier, [$this->rice->id => 2], '180.00', senior())->discount_total)->toBe('20.00')
        ->and(sell($this->cashier, [$this->rice->id => 2], '190.00', senior())->discount_total)->toBe('10.00');
});
