<?php

namespace App\Services\Procurement;

use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\Inventory\InventoryBatch;
use App\Models\Procurement\GoodsReceipt;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\PurchaseRequest;
use App\Models\Procurement\SupplierReturn;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Notifier;
use Illuminate\Support\Facades\DB;

/** Purchase request, purchase order, goods receipt and supplier return. */
class ProcurementService
{
    public function __construct(private InventoryService $inventory, private AuditLogger $audit, private Notifier $notifier) {}

    /** @param array{reason?: string|null, items: list<array{product_id: int, quantity: int, unit_cost: string}>} $data */
    public function requestPurchase(User $user, array $data): PurchaseRequest
    {
        return DB::transaction(function () use ($user, $data) {
            $request = PurchaseRequest::create([
                'request_number' => DocumentNumber::make('PR'),
                'requested_by' => $user->id,
                'requested_at' => today(),
                'reason' => $data['reason'] ?? null,
                'status' => 'pending',
            ]);
            $request->items()->createMany(array_map(fn (array $item) => [
                'product_id' => $item['product_id'],
                'requested_quantity' => $item['quantity'],
                'estimated_unit_cost' => $item['unit_cost'],
            ], $data['items']));
            $this->audit->record('purchase_request.created', 'procurement', $request);
            $this->notifier->holders(Permission::ReviewPurchaseRequest, "{$user->name} requested a purchase.", route('admin.purchase-requests.show', $request), $user);

            return $request;
        });
    }

    public function reviewRequest(PurchaseRequest $request, User $reviewer, bool $approve): void
    {
        DB::transaction(function () use ($request, $reviewer, $approve) {
            $request = PurchaseRequest::lockForUpdate()->findOrFail($request->id);
            ApprovalGuard::check($request, $request->requested_by, $reviewer);
            $request->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()]);
            $this->audit->record("purchase_request.{$request->status}", 'procurement', $request);
            $this->notifier->user($request->requested_by, "Purchase request {$request->request_number} was {$request->status}.", route('admin.purchase-requests.show', $request));
        });
    }

    /** @param array{supplier_id: int, purchase_request_id?: int|null, expected_delivery_date?: string|null, notes?: string|null, items: list<array{product_id: int, quantity: int, unit_cost: string}>} $data */
    public function createOrder(User $user, array $data): PurchaseOrder
    {
        return DB::transaction(function () use ($user, $data) {
            if ($requestId = $data['purchase_request_id'] ?? null) {
                $request = PurchaseRequest::lockForUpdate()->findOrFail($requestId);

                if ($request->status !== 'approved') {
                    throw new BusinessRuleException('This purchase request is not approved, or already has an order.');
                }

                $request->update(['status' => 'ordered']);
            }

            $items = array_map(fn (array $item) => [
                'product_id' => $item['product_id'],
                'ordered_quantity' => $item['quantity'],
                'unit_cost' => $item['unit_cost'],
                'line_total' => bcmul((string) $item['unit_cost'], (string) $item['quantity'], 2),
            ], $data['items']);
            $total = array_reduce($items, fn (string $sum, array $item) => bcadd($sum, $item['line_total'], 2), '0');

            $order = PurchaseOrder::create([
                'po_number' => DocumentNumber::make('PO'),
                'purchase_request_id' => $requestId,
                'supplier_id' => $data['supplier_id'],
                'created_by' => $user->id,
                'order_date' => today(),
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'status' => 'pending',
                'subtotal' => $total,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
            ]);
            $order->items()->createMany($items);
            $this->audit->record('purchase_order.created', 'procurement', $order, null, ['total' => $total]);
            $this->notifier->holders(Permission::ApprovePurchaseOrder, "Purchase order {$order->po_number} needs approval.", route('admin.purchase-orders.show', $order), $user);

            return $order;
        });
    }

    public function decideOrder(PurchaseOrder $order, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($order, $approver, $approve) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($order->id);
            ApprovalGuard::check($order, $order->created_by, $approver);
            $order->update(['status' => $approve ? 'approved' : 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()]);

            if (! $approve) {
                $this->reopenRequest($order);
            }

            $this->audit->record("purchase_order.{$order->status}", 'procurement', $order);
            $this->notifier->user($order->created_by, "Purchase order {$order->po_number} was {$order->status}.", route('admin.purchase-orders.show', $order));
        });
    }

    /** Stop waiting for what has not arrived. */
    public function closeOrder(PurchaseOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $order = PurchaseOrder::lockForUpdate()->findOrFail($order->id);
            $status = ['pending' => 'cancelled', 'approved' => 'cancelled', 'partially_received' => 'closed'][$order->status]
                ?? throw new BusinessRuleException('This order is already finished.');
            $order->update(['status' => $status]);

            if ($status === 'cancelled') {
                $this->reopenRequest($order);
            }

            $this->audit->record("purchase_order.{$status}", 'procurement', $order);
        });
    }

    /**
     * Adds accepted units to stock as batches and updates each product's cost to the price paid.
     *
     * @param  array{supplier_delivery_reference?: string|null, notes?: string|null, lines: array<int, array<string, mixed>>}  $data  Lines keyed by order item id.
     */
    public function receive(PurchaseOrder $order, User $user, array $data): GoodsReceipt
    {
        return DB::transaction(function () use ($order, $user, $data) {
            $order = PurchaseOrder::with('items.product')->lockForUpdate()->findOrFail($order->id);

            if (! in_array($order->status, ['approved', 'partially_received'], true)) {
                throw new BusinessRuleException('Only an approved order can be received.');
            }

            $receipt = GoodsReceipt::create([
                'receipt_number' => DocumentNumber::make('GR'),
                'purchase_order_id' => $order->id,
                'received_by' => $user->id,
                'received_at' => now(),
                'status' => 'completed',
                'supplier_delivery_reference' => $data['supplier_delivery_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($order->items->sortBy('product_id') as $item) {
                $line = $data['lines'][$item->id] ?? [];
                $accepted = (int) ($line['accepted'] ?? 0);
                $rejected = (int) ($line['rejected'] ?? 0);

                if ($accepted + $rejected === 0) {
                    continue;
                }

                if ($accepted > $item->ordered_quantity - $item->received_quantity) {
                    throw new BusinessRuleException("More {$item->product->name} was accepted than is still on order.");
                }

                if ($accepted > 0 && $item->product->track_expiration && blank($line['expires_at'] ?? null)) {
                    throw new BusinessRuleException("Enter the expiry date of {$item->product->name}.");
                }

                $receiptItem = $receipt->items()->create([
                    'purchase_order_item_id' => $item->id,
                    'delivered_quantity' => $accepted + $rejected,
                    'accepted_quantity' => $accepted,
                    'rejected_quantity' => $rejected,
                    'rejection_reason' => $line['rejection_reason'] ?? null,
                ]);

                if ($accepted > 0) {
                    $batch = InventoryBatch::create([
                        'product_id' => $item->product_id,
                        'goods_receipt_item_id' => $receiptItem->id,
                        'batch_number' => $line['batch_number'] ?? null,
                        'expires_at' => $line['expires_at'] ?? null,
                        'quantity_received' => $accepted,
                        'quantity_remaining' => 0,
                        'unit_cost' => $item->unit_cost,
                    ]);
                    $item->product->update(['cost_price' => $item->unit_cost]);
                    $this->inventory->add($item->product, $accepted, 'receipt', $receipt, $user, null, $batch);
                    $item->increment('received_quantity', $accepted);
                }
            }

            if ($receipt->items()->doesntExist()) {
                throw new BusinessRuleException('Enter at least one delivered quantity.');
            }

            $isComplete = $order->items->every(fn ($item) => $item->received_quantity >= $item->ordered_quantity);
            $hasStock = $order->items->contains(fn ($item) => $item->received_quantity > 0);
            $order->update(['status' => $isComplete ? 'received' : ($hasStock ? 'partially_received' : 'approved')]);
            $this->audit->record('goods.received', 'procurement', $receipt);

            return $receipt;
        });
    }

    /** @param array{reason: string, quantities: array<int, int|null>} $data Quantities keyed by batch id. */
    public function returnToSupplier(GoodsReceipt $receipt, User $user, array $data): SupplierReturn
    {
        return DB::transaction(function () use ($receipt, $user, $data) {
            $quantities = array_filter(array_map('intval', $data['quantities']));
            $batches = InventoryBatch::with('product')->whereIn('goods_receipt_item_id', $receipt->items()->select('id'))->orderBy('product_id')->findMany(array_keys($quantities));

            if ($batches->isEmpty()) {
                throw new BusinessRuleException('Enter at least one quantity to return.');
            }

            $return = SupplierReturn::create([
                'return_number' => DocumentNumber::make('SR'),
                'supplier_id' => $receipt->purchaseOrder->supplier_id,
                'goods_receipt_id' => $receipt->id,
                'processed_by' => $user->id,
                'returned_at' => now(),
                'status' => 'completed',
                'reason' => $data['reason'],
            ]);
            $total = '0';

            foreach ($batches as $batch) {
                $quantity = $quantities[$batch->id];
                $lineTotal = bcmul($batch->unit_cost, (string) $quantity, 2);
                $total = bcadd($total, $lineTotal, 2);
                $return->items()->create(['product_id' => $batch->product_id, 'inventory_batch_id' => $batch->id, 'quantity' => $quantity, 'unit_cost' => $batch->unit_cost, 'line_total' => $lineTotal]);
                $this->inventory->remove($batch->product, $quantity, 'supplier_return', $return, $user, $data['reason'], $batch);
            }

            $return->update(['total_value' => $total]);
            $this->audit->record('goods.returned', 'procurement', $return, null, ['total' => $total], $data['reason']);

            return $return;
        });
    }

    private function reopenRequest(PurchaseOrder $order): void
    {
        PurchaseRequest::whereKey($order->purchase_request_id)->where('status', 'ordered')->update(['status' => 'approved']);
    }
}
