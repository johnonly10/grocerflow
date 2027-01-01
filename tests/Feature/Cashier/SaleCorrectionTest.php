<?php

use App\Enums\Role;
use App\Models\Loyalty\LoyaltyAccount;
use App\Models\Product\Product;
use App\Models\Sales\Refund;
use App\Models\Sales\TransactionAuthorization;
use App\Services\Customer\LoyaltyService;

beforeEach(function () {
    $this->cashier = userWithRole(Role::Cashier);
    $this->approver = userWithRole(Role::SuperAdmin);
    $this->product = Product::factory()->withStock(50)->create(['selling_price' => '100.00']);
    $this->shift = openShift($this->cashier);
});

function requestRefund($test, $sale, int $quantity, string $disposition = 'restock')
{
    return $test->actingAs($test->cashier)->post(route('cashier.transactions.refund.store', $sale), ['reason' => 'Changed mind', 'items' => [$sale->items()->value('id') => ['quantity' => $quantity, 'disposition' => $disposition]]]);
}

function decideLatest($test, string $decision = 'approve')
{
    return $test->actingAs($test->approver)->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.authorizations.decide', TransactionAuthorization::latest('id')->first()), ['decision' => $decision]);
}

it('refunds part of a sale after approval', function () {
    $member = app(LoyaltyService::class)->enroll(userWithRole(Role::Customer));
    $sale = sell($this->cashier, [$this->product->id => 4], '400.00', ['member_number' => $member->member_number]);
    $earned = LoyaltyAccount::sole()->points_balance;

    requestRefund($this, $sale, 1)->assertSessionHas('success');
    expect(stockOf($this->product))->toBe(46)->and($this->shift->fresh()->expected_cash)->toBe('1400.00');
    requestRefund($this, $sale, 1)->assertSessionHas('error');

    decideLatest($this)->assertSessionHas('success');
    expect(stockOf($this->product))->toBe(47)
        ->and($this->shift->fresh()->expected_cash)->toBe('1300.00')
        ->and($this->shift->fresh()->refund_total)->toBe('100.00')
        ->and($sale->fresh()->status)->toBe('completed')
        ->and(LoyaltyAccount::sole()->points_balance)->toBe($earned - intdiv($earned, 4));

    decideLatest($this)->assertSessionHas('error');
    expect(stockOf($this->product))->toBe(47);

    requestRefund($this, $sale, 4)->assertSessionHas('error');
    requestRefund($this, $sale, 3, 'discard');
    decideLatest($this);
    expect(stockOf($this->product))->toBe(47)->and($sale->fresh()->status)->toBe('refunded')->and(LoyaltyAccount::sole()->points_balance)->toBe(0);
    foreach ([route('admin.sales.show', $sale), route('admin.authorizations.index')] as $url) {
        $this->get($url)->assertOk();
    }
    $this->actingAs($this->cashier)->get(route('cashier.transactions.show', $sale))->assertOk()->assertSee('Refunded');
});

it('returns exactly what was paid when a discounted line is refunded in parts', function () {
    $sale = sell($this->cashier, [$this->product->id => 3], '300.00');
    $sale->items()->update(['line_total' => '100.00']);

    foreach ([1, 1, 1] as $quantity) {
        requestRefund($this, $sale, $quantity);
        decideLatest($this);
    }

    expect(Refund::orderBy('id')->pluck('refund_amount')->all())->toBe(['33.33', '33.34', '33.33']);
});

it('leaves everything unchanged when a refund is rejected', function () {
    $sale = sell($this->cashier, [$this->product->id => 2], '200.00');
    requestRefund($this, $sale, 2);
    decideLatest($this, 'reject');

    expect(stockOf($this->product))->toBe(48)->and($this->shift->fresh()->expected_cash)->toBe('1200.00')->and($sale->fresh()->status)->toBe('completed');
});

it('needs approval permission and a confirmed password', function () {
    $sale = sell($this->cashier, [$this->product->id => 1], '100.00');
    requestRefund($this, $sale, 1);
    $authorization = TransactionAuthorization::sole();

    $this->actingAs(userWithRole(Role::Admin))->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.authorizations.decide', $authorization), ['decision' => 'approve'])->assertForbidden();
    $this->get(route('admin.authorizations.index'))->assertForbidden();
    $this->actingAs($this->approver)->withSession(['auth.password_confirmed_at' => 0])->patch(route('admin.authorizations.decide', $authorization), ['decision' => 'approve'])->assertRedirect(route('password.confirm'));

    expect($authorization->fresh()->status)->toBe('pending');
});

it('refuses a refund line from another sale', function () {
    $sale = sell($this->cashier, [$this->product->id => 1], '100.00');
    $other = sell($this->cashier, [$this->product->id => 1], '100.00');

    $this->actingAs($this->cashier)->post(route('cashier.transactions.refund.store', $sale), ['reason' => 'x', 'items' => [$other->items()->value('id') => ['quantity' => 1, 'disposition' => 'restock']]])->assertNotFound();

    expect(Refund::count())->toBe(0);
});

it('voids a sale and puts everything back', function () {
    $sale = sell($this->cashier, [$this->product->id => 5], '500.00');
    $this->actingAs($this->cashier)->post(route('cashier.transactions.void', $sale), ['reason' => 'Wrong customer'])->assertSessionHas('success');
    decideLatest($this);

    expect($sale->fresh()->status)->toBe('voided')
        ->and(stockOf($this->product))->toBe(50)
        ->and($this->shift->fresh()->only(['cash_sales', 'expected_cash']))->toBe(['cash_sales' => '0.00', 'expected_cash' => '1000.00']);
    $this->assertDatabaseHas('transaction_voids', ['sale_id' => $sale->id, 'status' => 'completed']);
});

it('refuses a void after the shift was closed', function () {
    $sale = sell($this->cashier, [$this->product->id => 1], '100.00');
    $this->shift->update(['status' => 'closed', 'closed_at' => now()]);

    $this->actingAs($this->cashier)->post(route('cashier.transactions.void', $sale), ['reason' => 'x'])->assertSessionHas('error');
});

it('lets another cashier refund a sale found by its full number, but not void or read it', function () {
    $sale = sell($this->cashier, [$this->product->id => 1], '100.00');
    $other = userWithRole(Role::Cashier);
    $shift = openShift($other, '500');
    $this->actingAs($other)->get(route('cashier.transactions.show', $sale))->assertForbidden();
    $this->post(route('cashier.transactions.void', $sale), ['reason' => 'x'])->assertForbidden();
    $this->get(route('cashier.transactions.index', ['search' => $sale->sale_number]))->assertSee(route('cashier.transactions.refund', $sale));
    $this->get(route('cashier.transactions.index', ['search' => substr($sale->sale_number, 0, 8)]))->assertDontSee(route('cashier.transactions.refund', $sale));

    $this->get(route('cashier.transactions.refund', $sale))->assertOk();
    $this->post(route('cashier.transactions.refund.store', $sale), ['reason' => 'Broken', 'items' => [$sale->items()->value('id') => ['quantity' => 1, 'disposition' => 'discard']]])->assertSessionHas('success');
    decideLatest($this)->assertSessionHas('success');

    expect($shift->fresh()->expected_cash)->toBe('400.00')->and($this->shift->fresh()->expected_cash)->toBe('1100.00');
});
