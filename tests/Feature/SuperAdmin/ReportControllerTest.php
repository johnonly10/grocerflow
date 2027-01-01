<?php

use App\Enums\Role;
use App\Models\Product\Product;
use App\Models\Sales\Sale;
use App\Models\Sales\TransactionAuthorization;
use App\Services\Shared\SalesReportService;
use App\Services\Shared\SettingService;

it('adds up completed sales inside the chosen dates', function () {
    $cashier = userWithRole(Role::Cashier);
    $product = Product::factory()->create();

    foreach ([['2026-12-01 00:00:00', '10.00', 'completed'], ['2026-12-02 23:59:59', '20.50', 'completed'], ['2026-12-03 00:00:00', '99.00', 'completed'], ['2026-12-02 12:00:00', '50.00', 'voided']] as $i => [$soldAt, $total, $status]) {
        Sale::create(['sale_number' => "S{$i}", 'cashier_id' => $cashier->id, 'status' => $status, 'total_amount' => $total, 'sold_at' => $soldAt])
            ->items()->create(['product_id' => $product->id, 'product_name' => 'Rice', 'sku' => 'R', 'quantity' => 1, 'unit_price' => $total, 'line_total' => $total]);
    }
    $reports = app(SalesReportService::class);
    [$from, $to] = [now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 2)];

    expect((float) $reports->summary($from, $to)['revenue'])->toBe(30.5)
        ->and($reports->dailyRevenue($from, $to)->all())->toBe(['2026-12-01' => 10.0, '2026-12-02' => 20.5])
        ->and($reports->topProducts($from, $to)->sole()['units'])->toBe(2);

    $this->actingAs(userWithRole(Role::SuperAdmin))->get(route('super-admin.reports.index', ['from' => '2026-12-01', 'to' => '2026-12-02']))->assertOk()->assertSee('30.50');
});

it('splits sales, refunds and profit into wholesale and regular', function () {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier, '5000');
    app(SettingService::class)->save(['tax_rate' => '12']);
    $bulk = Product::factory()->withStock(100)->create(['cost_price' => '70.00', 'selling_price' => '100.00', 'wholesale_price' => '90.00', 'wholesale_min_quantity' => 10]);
    $single = Product::factory()->withStock(100)->create(['selling_price' => '30.00']);
    $mixed = sell($cashier, [$bulk->id => 10, $single->id => 2], '960.00');
    sell($cashier, [$bulk->id => 1], '100.00');
    $voided = sell($cashier, [$bulk->id => 20], '1800.00');

    $lines = $mixed->items()->pluck('id', 'product_id');
    $this->actingAs($cashier)->post(route('cashier.transactions.refund.store', $mixed), ['reason' => 'x', 'items' => [
        $lines[$bulk->id] => ['quantity' => 3, 'disposition' => 'restock'],
        $lines[$single->id] => ['quantity' => 1, 'disposition' => 'discard'],
    ]])->assertSessionHas('success');
    $this->post(route('cashier.transactions.void', $voided), ['reason' => 'x'])->assertSessionHas('success');
    $boss = userWithRole(Role::SuperAdmin);
    $this->actingAs($boss)->withSession(['auth.password_confirmed_at' => time()]);
    foreach (TransactionAuthorization::all() as $authorization) {
        $this->patch(route('admin.authorizations.decide', $authorization), ['decision' => 'approve'])->assertSessionHas('success');
    }

    $reports = app(SalesReportService::class);
    $summary = $reports->summary(now(), now());

    expect($reports->byPrice(now(), now(), $summary))->toBe([
        'wholesale' => ['units' => 10, 'sales' => '900.00', 'refunds' => '270.00', 'revenue' => '630.00'],
        'regular' => ['units' => 3, 'sales' => '160.00', 'refunds' => '30.00', 'revenue' => '130.00'],
    ])->and($summary['revenue'])->toBe('760.00');

    // Restocked goods lower the cost again, discarded goods do not. Both rows add up to the whole profit.
    $profit = $reports->profit(now(), now());
    $split = $reports->profitByPrice(now(), now(), $reports->byPrice(now(), now(), $summary), $profit);
    expect($split)->toBe([
        'wholesale' => ['revenue' => '630.00', 'tax' => '67.50', 'cost_of_goods' => '490.00', 'profit' => '72.50'],
        'regular' => ['revenue' => '130.00', 'tax' => '13.93', 'cost_of_goods' => '90.00', 'profit' => '26.07'],
    ])->and($profit['profit'])->toBe(bcadd($split['wholesale']['profit'], $split['regular']['profit'], 2));

    // The single unit sold at the regular price and the voided sale are left out.
    $row = ['name' => $bulk->name, 'units' => 10, 'sales' => '900.00', 'refunds' => '270.00'];
    expect($reports->wholesaleProducts(now(), now())->all())->toBe([$bulk->id => $row])
        ->and($reports->wholesaleProducts(now(), now(), '67.50')->all())->toBe([$bulk->id => [...$row, 'tax' => '67.50', 'cost_of_goods' => '490.00', 'profit' => '72.50']]);
    $this->get(route('super-admin.reports.index'))->assertOk()->assertSee('Wholesale and regular sales')->assertSee('630.00')->assertSee('72.50');
    $this->actingAs(userWithRole(Role::Admin))->get(route('admin.reports.index'))->assertOk()->assertSee('630.00')->assertDontSee('72.50')->assertDontSee('Profit on wholesale');
});

it('adds the profit of each wholesale product up to the wholesale row, also when older sales are refunded', function () {
    $cashier = userWithRole(Role::Cashier);
    openShift($cashier, '5000');
    app(SettingService::class)->save(['tax_rate' => '12']);
    [$old, $rice, $soap, $oil] = collect(['Old', 'Rice', 'Soap', 'Oil'])->map(fn (string $name) => Product::factory()->withStock(100)->create(['name' => $name, 'cost_price' => '7.10', 'selling_price' => '12.00', 'wholesale_price' => '9.97', 'wholesale_min_quantity' => 3]))->all();
    $earlier = sell($cashier, [$old->id => 4], '39.88');
    $this->travel(2)->days();
    sell($cashier, [$rice->id => 3, $soap->id => 5, $oil->id => 7], '149.55');
    $this->actingAs($cashier)->post(route('cashier.transactions.refund.store', $earlier), ['reason' => 'x', 'items' => [$earlier->items()->value('id') => ['quantity' => 1, 'disposition' => 'restock']]]);
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => now()->timestamp])->patch(route('admin.authorizations.decide', TransactionAuthorization::sole()), ['decision' => 'approve'])->assertSessionHas('success');

    $reports = app(SalesReportService::class);
    $wholesale = $reports->profitByPrice(now(), now(), $reports->byPrice(now(), now(), $reports->summary(now(), now())), $reports->profit(now(), now()))['wholesale'];
    $rows = $reports->wholesaleProducts(now(), now(), $wholesale['tax']);

    expect($rows->keys()->all())->toBe([$oil->id, $soap->id, $rice->id, $old->id])
        ->and($rows[$old->id])->toBe(['name' => 'Old', 'units' => 0, 'sales' => '0.00', 'refunds' => '9.97', 'tax' => '0.00', 'cost_of_goods' => '-7.10', 'profit' => '-2.87']);
    foreach (['tax', 'cost_of_goods', 'profit'] as $key) {
        expect($rows->pluck($key)->reduce(fn (string $sum, string $amount) => bcadd($sum, $amount, 2), '0.00'))->toBe($wholesale[$key]);
    }
});

it('adds the profit of top products up to the whole profit, with discounts and refunds', function () {
    $this->actingAs($cashier = userWithRole(Role::Cashier));
    openShift($cashier, '5000');
    app(SettingService::class)->save(['tax_rate' => '12']);
    $rice = Product::factory()->withStock(100)->create(['cost_price' => '20.00', 'selling_price' => '33.33', 'wholesale_price' => '30.00', 'wholesale_min_quantity' => 10, 'is_basic_good' => true]);
    $soap = Product::factory()->withStock(100)->create(['cost_price' => '5.00', 'selling_price' => '8.00']);
    sell($cashier, [$rice->id => 10], '300.00');
    $sale = sell($cashier, [$rice->id => 7, $soap->id => 2], '237.64', ['special_discount' => ['type' => 'senior', 'id_number' => 'X1', 'holder_name' => 'X']]);
    $this->post(route('cashier.transactions.refund.store', $sale), ['reason' => 'x', 'items' => [$sale->items()->where('product_id', $rice->id)->value('id') => ['quantity' => 3, 'disposition' => 'restock']]]);
    $this->actingAs(userWithRole(Role::SuperAdmin))->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.authorizations.decide', TransactionAuthorization::sole()), ['decision' => 'approve'])->assertSessionHas('success');

    $reports = app(SalesReportService::class);
    $profit = $reports->profit(now(), now());
    $rows = $reports->topProducts(now(), now(), $profit['tax']);

    // Three of seven units of a 221.64 line: 94.99, which is not three times a rounded unit amount.
    expect($rows->keys()->all())->toBe([$rice->id, $soap->id])
        ->and($rows[$rice->id])->toMatchArray(['units' => 17, 'sales' => '521.64', 'refunds' => '94.99', 'cost_of_goods' => '280.00'])
        ->and($reports->topProducts(now(), now(), $profit['tax'], limit: 1)->keys()->all())->toBe([$rice->id]);
    foreach (['tax', 'cost_of_goods', 'profit'] as $key) {
        expect(bcadd($rows[$rice->id][$key], $rows[$soap->id][$key], 2))->toBe($profit[$key]);
    }
});

it('rejects a reversed date range', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin))->get(route('super-admin.reports.index', ['from' => '2026-12-05', 'to' => '2026-12-01']))->assertSessionHasErrors('to');
});
