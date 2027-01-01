<?php

use App\Enums\Role;
use App\Models\Inventory\InventoryBatch;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\PurchaseRequest;
use App\Models\Product\Product;
use App\Models\Supplier\Supplier;

beforeEach(function () {
    $this->admin = userWithRole(Role::Admin);
    $this->approver = userWithRole(Role::SuperAdmin);
    $this->supplier = Supplier::create(['code' => 'SUP1', 'name' => 'Fresh Farm', 'status' => 'active']);
    $this->milk = Product::factory()->withStock(0)->create(['track_expiration' => true, 'cost_price' => '10.00']);
});

function approvedOrder($test, int $quantity = 10, string $cost = '12.50'): PurchaseOrder
{
    $test->actingAs($test->admin)->post(route('admin.purchase-orders.store'), [
        'supplier_id' => $test->supplier->id,
        'items' => [['product_id' => $test->milk->id, 'quantity' => $quantity, 'unit_cost' => $cost]],
    ])->assertSessionHasNoErrors();
    $order = PurchaseOrder::latest('id')->first();
    $test->actingAs($test->approver)->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.purchase-orders.decide', $order), ['decision' => 'approve']);

    return $order->fresh('items');
}

it('goes from request to order, delivery and stock', function () {
    $this->actingAs($this->admin)->post(route('admin.purchase-requests.store'), ['items' => [['product_id' => $this->milk->id, 'quantity' => 10, 'unit_cost' => '12']]])->assertSessionHasNoErrors();
    $request = PurchaseRequest::sole();
    $this->actingAs($this->approver)->patch(route('admin.purchase-requests.decide', $request), ['decision' => 'approve']);
    expect($request->fresh()->status)->toBe('approved');

    $this->actingAs($this->admin)->get(route('admin.purchase-orders.create', ['request' => $request->id]))->assertOk()->assertSee($request->request_number);
    $this->post(route('admin.purchase-orders.store'), [
        'supplier_id' => $this->supplier->id, 'purchase_request_id' => $request->id,
        'items' => [['product_id' => $this->milk->id, 'quantity' => 10, 'unit_cost' => '12.50']],
    ]);
    $order = PurchaseOrder::with('items')->sole();
    expect($order->total_amount)->toBe('125.00')->and($request->fresh()->status)->toBe('ordered');

    $this->actingAs($this->approver)->withSession(['auth.password_confirmed_at' => time()])->patch(route('admin.purchase-orders.decide', $order), ['decision' => 'approve']);
    $line = $order->items->first()->id;
    $this->actingAs($this->admin)->post(route('admin.purchase-orders.receive', $order), ['lines' => [$line => ['accepted' => 6, 'rejected' => 1, 'rejection_reason' => 'Dented', 'batch_number' => 'B1', 'expires_at' => today()->addMonth()->toDateString()]]])->assertSessionHasNoErrors();

    expect(stockOf($this->milk))->toBe(6)
        ->and($order->fresh()->status)->toBe('partially_received')
        ->and($this->milk->fresh()->cost_price)->toBe('12.50');
    $this->assertDatabaseHas('inventory_batches', ['batch_number' => 'B1', 'quantity_remaining' => 6]);

    $this->post(route('admin.purchase-orders.receive', $order), ['lines' => [$line => ['accepted' => 4, 'expires_at' => today()->addMonth()->toDateString()]]]);
    expect($order->fresh()->status)->toBe('received')->and(stockOf($this->milk))->toBe(10);

    foreach (['admin.purchase-requests.show' => $request, 'admin.purchase-orders.show' => $order, 'admin.goods-receipts.show' => $order->receipts()->first()] as $route => $record) {
        $this->get(route($route, $record))->assertOk();
    }
});

it('refuses to receive more than was ordered, or without a needed expiry date', function (array $line) {
    $order = approvedOrder($this);

    $this->actingAs($this->admin)->post(route('admin.purchase-orders.receive', $order), ['lines' => [$order->items->first()->id => $line]])->assertSessionHas('error');

    expect(stockOf($this->milk))->toBe(0)->and($order->receipts()->count())->toBe(0);
})->with([
    'too many' => [['accepted' => 11, 'expires_at' => '2099-01-01']],
    'no expiry date' => [['accepted' => 5]],
    'nothing entered' => [['accepted' => 0]],
]);

it('does not let the creator approve their own order', function () {
    $this->actingAs($this->approver)->withSession(['auth.password_confirmed_at' => time()])->post(route('admin.purchase-orders.store'), [
        'supplier_id' => $this->supplier->id, 'items' => [['product_id' => $this->milk->id, 'quantity' => 1, 'unit_cost' => '1']],
    ]);
    $order = PurchaseOrder::sole();

    $this->patch(route('admin.purchase-orders.decide', $order), ['decision' => 'approve'])->assertSessionHas('error');

    expect($order->fresh()->status)->toBe('pending');
});

it('refuses deliveries on an order that is not approved', function () {
    $this->actingAs($this->admin)->post(route('admin.purchase-orders.store'), ['supplier_id' => $this->supplier->id, 'items' => [['product_id' => $this->milk->id, 'quantity' => 5, 'unit_cost' => '1']]]);
    $order = PurchaseOrder::with('items')->sole();

    $this->post(route('admin.purchase-orders.receive', $order), ['lines' => [$order->items->first()->id => ['accepted' => 5, 'expires_at' => '2099-01-01']]])->assertSessionHas('error');

    expect(stockOf($this->milk))->toBe(0);
});

it('returns goods from the delivered batch only', function () {
    $order = approvedOrder($this);
    $this->actingAs($this->admin)->post(route('admin.purchase-orders.receive', $order), ['lines' => [$order->items->first()->id => ['accepted' => 10, 'expires_at' => '2099-01-01']]]);
    $receipt = $order->receipts()->sole();
    $batch = InventoryBatch::sole();
    $foreignBatch = InventoryBatch::create(['product_id' => $this->milk->id, 'quantity_received' => 5, 'quantity_remaining' => 5, 'unit_cost' => '1']);

    $this->post(route('admin.goods-receipts.return', $receipt), ['reason' => 'Sour', 'quantities' => [$batch->id => 4, $foreignBatch->id => 2]])->assertSessionHas('success');
    expect(stockOf($this->milk))->toBe(6)->and($batch->fresh()->quantity_remaining)->toBe(6)->and($foreignBatch->fresh()->quantity_remaining)->toBe(5);
    $this->assertDatabaseHas('supplier_returns', ['goods_receipt_id' => $receipt->id, 'total_value' => '50.00']);

    $this->post(route('admin.goods-receipts.return', $receipt), ['reason' => 'Sour', 'quantities' => [$batch->id => 7]])->assertSessionHas('error');
    expect(stockOf($this->milk))->toBe(6);
});
