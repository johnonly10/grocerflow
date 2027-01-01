<?php

namespace App\Services\Sales;

use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryMovement;
use App\Models\Product\Product;
use App\Models\Sales\CashierShift;
use App\Models\Sales\Refund;
use App\Models\Sales\RefundItem;
use App\Models\Sales\Sale;
use App\Models\Sales\TransactionAuthorization;
use App\Models\Sales\TransactionVoid;
use App\Models\User;
use App\Services\Cashier\ShiftService;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;
use App\Services\Inventory\InventoryService;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Money;
use App\Services\Shared\Notifier;
use Illuminate\Support\Facades\DB;

/**
 * Refunds and voids. A cashier requests, someone else approves, and only the approval moves money, stock and points.
 * Lock order is the same as at checkout: shift, sale, stock.
 */
class SaleCorrectionService
{
    public function __construct(
        private ShiftService $shifts,
        private InventoryService $inventory,
        private LoyaltyService $loyalty,
        private VoucherService $vouchers,
        private AuditLogger $audit,
        private Notifier $notifier,
    ) {}

    /** @param array{reason: string, items: array<int, array{quantity?: int|null, disposition: string}>} $data Items keyed by sale item id. */
    public function requestRefund(Sale $sale, User $cashier, array $data): Refund
    {
        return DB::transaction(function () use ($sale, $cashier, $data) {
            $sale = Sale::with(['items', 'payments'])->lockForUpdate()->findOrFail($sale->id);
            $this->ensureCorrectable($sale);
            $lines = array_filter($data['items'], fn (array $line) => (int) ($line['quantity'] ?? 0) > 0);

            if ($lines === []) {
                throw new BusinessRuleException('Enter at least one quantity to refund.');
            }

            $authorization = $this->authorization($sale, $cashier, 'refund', $data['reason']);
            $refund = Refund::create([
                'refund_number' => DocumentNumber::make('RF'),
                'sale_id' => $sale->id,
                'requested_by' => $cashier->id,
                'transaction_authorization_id' => $authorization->id,
                'refund_amount' => 0,
                'refund_method' => $sale->payments->first()->payment_method->value,
                'reason' => $data['reason'],
                'status' => 'pending',
            ]);

            foreach ($lines as $saleItemId => $line) {
                $refund->items()->create([
                    'sale_item_id' => $sale->items->findOrFail($saleItemId)->id,
                    'quantity' => $line['quantity'],
                    'refund_unit_amount' => 0,
                    'restock_disposition' => $line['disposition'],
                ]);
            }

            $this->price($refund);
            $authorization->update(['amount' => $refund->refund_amount]);
            $this->announce($authorization, $cashier, Permission::ApproveRefund);

            return $refund;
        });
    }

    public function requestVoid(Sale $sale, User $cashier, string $reason): void
    {
        DB::transaction(function () use ($sale, $cashier, $reason) {
            $sale = Sale::with('shift')->lockForUpdate()->findOrFail($sale->id);
            $this->ensureCorrectable($sale);
            $this->ensureVoidable($sale, $sale->shift);
            $authorization = $this->authorization($sale, $cashier, 'void', $reason);
            TransactionVoid::create(['sale_id' => $sale->id, 'requested_by' => $cashier->id, 'transaction_authorization_id' => $authorization->id, 'reason' => $reason, 'status' => 'pending']);
            $this->announce($authorization, $cashier, Permission::ApproveVoid);
        });
    }

    public function decide(TransactionAuthorization $authorization, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($authorization, $approver, $approve) {
            $shift = null;
            if ($approve) {
                $shift = $authorization->action_type === 'void'
                    ? CashierShift::lockForUpdate()->find($authorization->sale->cashier_shift_id)
                    : $this->lockPayingShift($authorization->requester);
            }

            $sale = Sale::with(['items', 'payments'])->lockForUpdate()->findOrFail($authorization->sale_id);
            $authorization = TransactionAuthorization::lockForUpdate()->findOrFail($authorization->id);
            ApprovalGuard::check($authorization, $authorization->requested_by, $approver);

            if ($approve) {
                $authorization->action_type === 'void' ? $this->applyVoid($sale, $shift, $approver) : $this->applyRefund($authorization->refund, $sale, $shift, $approver);
            }

            $status = $approve ? 'approved' : 'rejected';
            $authorization->update(['status' => $status, 'approved_by' => $approver->id, "{$status}_at" => now()]);
            Refund::where('transaction_authorization_id', $authorization->id)->update(['status' => $approve ? 'completed' : 'rejected', 'approved_by' => $approver->id, 'refunded_at' => $approve ? now() : null]);
            TransactionVoid::where('transaction_authorization_id', $authorization->id)->update(['status' => $approve ? 'completed' : 'rejected', 'approved_by' => $approver->id, 'voided_at' => $approve ? now() : null]);

            $this->audit->record("{$authorization->action_type}.{$status}", 'sales', $sale, null, ['amount' => $authorization->refund?->refund_amount ?? $authorization->amount], $authorization->reason);
            $this->notifier->user($authorization->requested_by, ucfirst($authorization->action_type)." of {$sale->sale_number} was {$status}.", route('cashier.transactions.show', $sale));
        });
    }

    private function applyRefund(Refund $refund, Sale $sale, CashierShift $shift, User $approver): void
    {
        // Priced again, because an earlier request for the same sale may have been decided since.
        $this->price($refund);
        $refund->update(['status' => 'completed']);

        $shift->refund_total = bcadd($shift->refund_total, $refund->refund_amount, 2);
        if ($refund->refund_method === PaymentMethod::Cash->value) {
            $shift->expected_cash = bcsub($shift->expected_cash, $refund->refund_amount, 2);

            if (bccomp($shift->expected_cash, '0', 2) < 0) {
                throw new BusinessRuleException('The cashier does not have enough cash in the drawer for this refund.');
            }
        }
        $shift->save();

        foreach ($refund->items()->with('saleItem.product')->get()->where('restock_disposition', 'restock')->sortBy('saleItem.product_id') as $item) {
            // The batch that expires first is the safe choice when the sale used several.
            $batch = InventoryBatch::whereIn('id', $this->saleMovements($sale)->where('product_id', $item->saleItem->product_id)->select('inventory_batch_id'))->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->first();
            $this->inventory->add($item->saleItem->product, $item->quantity, 'refund', $refund, $approver, $refund->reason, $batch);
        }

        $refunded = $this->refundedQuantities($sale, ['completed']);
        if ($sale->items->every(fn ($item) => ($refunded[$item->id] ?? 0) >= $item->quantity)) {
            $sale->update(['status' => 'refunded']);
        }

        $this->loyalty->reverseFromSale($sale, (string) $sale->refunds()->where('status', 'completed')->sum('refund_amount'), $approver);
    }

    private function applyVoid(Sale $sale, ?CashierShift $shift, User $approver): void
    {
        $this->ensureVoidable($sale, $shift);

        foreach ($this->saleMovements($sale)->orderBy('product_id')->get() as $movement) {
            $this->inventory->add(Product::withTrashed()->findOrFail($movement->product_id), -$movement->quantity_change, 'void', $sale, $approver, 'Sale voided', $movement->inventory_batch_id ? InventoryBatch::find($movement->inventory_batch_id) : null);
        }

        foreach ($sale->payments as $payment) {
            $column = $payment->payment_method === PaymentMethod::Cash ? 'cash_sales' : 'non_cash_sales';
            $shift->{$column} = bcsub($shift->{$column}, $payment->amount, 2);
            if ($column === 'cash_sales') {
                $shift->expected_cash = bcsub($shift->expected_cash, $payment->amount, 2);
            }
            $payment->update(['status' => 'voided']);
        }
        $shift->save();

        $this->loyalty->reverseFromSale($sale, $sale->total_amount, $approver);
        $this->vouchers->releaseFromVoidedSale($sale);
        $sale->update(['status' => 'voided']);
    }

    private function ensureCorrectable(Sale $sale): void
    {
        if ($sale->status !== 'completed') {
            throw new BusinessRuleException('This sale was already voided or fully refunded.');
        }

        if ($sale->authorizations()->where('status', 'pending')->exists()) {
            throw new BusinessRuleException('This sale already has a request waiting for approval.');
        }
    }

    private function ensureVoidable(Sale $sale, ?CashierShift $shift): void
    {
        if ($shift?->status !== 'open') {
            throw new BusinessRuleException('The shift of this sale is closed. Use a refund instead.');
        }

        if ($sale->refunds()->where('status', 'completed')->exists()) {
            throw new BusinessRuleException('Part of this sale was refunded, so it cannot be voided.');
        }
    }

    private function lockPayingShift(User $cashier): CashierShift
    {
        try {
            return $this->shifts->lockOpenShift($cashier);
        } catch (BusinessRuleException) {
            throw new BusinessRuleException("{$cashier->name} needs an open shift to pay out this refund.");
        }
    }

    /** Running totals per line, so refunding a line in parts never returns more or less than was paid. */
    private function price(Refund $refund): void
    {
        $total = '0.00';
        $refunded = $this->refundedQuantities($refund->sale_id, ['completed']);

        foreach ($refund->items()->with('saleItem')->get() as $item) {
            $line = $item->saleItem;
            $before = $refunded[$line->id] ?? 0;

            if ($before + $item->quantity > $line->quantity) {
                throw new BusinessRuleException('Only '.($line->quantity - $before)." of {$line->product_name} can still be refunded.");
            }

            $amount = bcsub(Money::share($line->line_total, $before + $item->quantity, $line->quantity), Money::share($line->line_total, $before, $line->quantity), 2);
            $item->update(['refund_unit_amount' => Money::share($amount, 1, $item->quantity), 'refund_amount' => $amount]);
            $total = bcadd($total, $amount, 2);
        }

        $refund->update(['refund_amount' => $total]);
    }

    /**
     * @param  list<string>  $statuses
     * @return array<int, int> Quantities keyed by sale item id.
     */
    public function refundedQuantities(Sale|int $sale, array $statuses): array
    {
        return RefundItem::whereIn('refund_id', Refund::where('sale_id', $sale instanceof Sale ? $sale->id : $sale)->whereIn('status', $statuses)->select('id'))
            ->selectRaw('sale_item_id, SUM(quantity) AS quantity')->groupBy('sale_item_id')->pluck('quantity', 'sale_item_id')->map(fn ($quantity) => (int) $quantity)->all();
    }

    private function saleMovements(Sale $sale)
    {
        return InventoryMovement::where('reference_type', 'Sale')->where('reference_id', $sale->id)->where('movement_type', 'sale');
    }

    private function authorization(Sale $sale, User $cashier, string $type, string $reason): TransactionAuthorization
    {
        return TransactionAuthorization::create(['sale_id' => $sale->id, 'requested_by' => $cashier->id, 'action_type' => $type, 'status' => 'pending', 'reason' => $reason, 'amount' => $sale->total_amount]);
    }

    private function announce(TransactionAuthorization $authorization, User $cashier, Permission $permission): void
    {
        $this->audit->record("{$authorization->action_type}.requested", 'sales', $authorization->sale, null, ['amount' => $authorization->amount], $authorization->reason);
        $this->notifier->holders($permission, "{$cashier->name} requested a {$authorization->action_type} of {$authorization->sale->sale_number}.", route('admin.authorizations.index'), $cashier);
    }
}
