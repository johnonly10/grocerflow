<?php

namespace App\Services\Inventory;

use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\Inventory\InventoryAdjustment;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryMovement;
use App\Models\Inventory\InventoryStock;
use App\Models\Product\Product;
use App\Models\User;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Notifier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes stock and batch quantities.
 * add() and remove() must run inside the caller's transaction. When changing several products, go in product id order to avoid deadlocks.
 */
class InventoryService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    public function add(Product $product, int $quantity, string $type, Model $reference, User $user, ?string $reason = null, ?InventoryBatch $batch = null): InventoryMovement
    {
        $stock = $this->lockStock($product);
        $batch?->increment('quantity_remaining', $quantity);
        $stock->quantity_on_hand += $quantity;
        $stock->save();

        return $this->record($product, $quantity, $stock->quantity_on_hand, $type, $reference, $user, $reason, $batch);
    }

    /**
     * Takes from the given batch, or from the batches that expire first and then from stock without a batch.
     * Writes one movement per batch and returns the last one.
     */
    public function remove(Product $product, int $quantity, string $type, Model $reference, User $user, ?string $reason = null, ?InventoryBatch $batch = null, bool $includeExpired = true): InventoryMovement
    {
        $stock = $this->lockStock($product);
        $batches = InventoryBatch::where('product_id', $product->id)->where('quantity_remaining', '>', 0)
            ->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('id')->lockForUpdate()->get();
        $withoutBatch = max(0, $stock->quantity_on_hand - $batches->sum('quantity_remaining'));
        $expired = $batches->filter(fn (InventoryBatch $b) => $b->expires_at?->isBefore(today()));
        $available = $stock->available() - ($includeExpired ? 0 : $expired->sum('quantity_remaining'));

        if ($batch) {
            $batches = $batches->where('id', $batch->id);
            $withoutBatch = 0;
            $available = min($available, (int) $batches->sum('quantity_remaining'));
        } elseif (! $includeExpired) {
            $batches = $batches->diff($expired);
        }

        if ($available < $quantity) {
            throw new BusinessRuleException("Not enough stock for {$product->name}. Available: ".max(0, $available).'.');
        }

        $movement = null;
        foreach ([...$batches->all(), null] as $source) {
            $taken = min($quantity, $source ? $source->quantity_remaining : $withoutBatch);

            if ($taken > 0) {
                $source?->decrement('quantity_remaining', $taken);
                $stock->quantity_on_hand -= $taken;
                $quantity -= $taken;
                $movement = $this->record($product, -$taken, $stock->quantity_on_hand, $type, $reference, $user, $reason, $source);
            }
        }
        $stock->save();

        return $movement;
    }

    /** @param array{product_id: int, adjustment_type: string, quantity_change: int, reason: string} $data */
    public function requestAdjustment(User $user, array $data): InventoryAdjustment
    {
        return DB::transaction(function () use ($user, $data) {
            $product = Product::with('stock')->findOrFail($data['product_id']);

            $adjustment = InventoryAdjustment::create([
                ...$data,
                'adjustment_number' => DocumentNumber::make('ADJ'),
                'requested_by' => $user->id,
                'quantity_before' => $product->stock->quantity_on_hand,
                'unit_cost' => $product->cost_price,
                'status' => 'pending',
            ]);
            $this->audit->record('adjustment.requested', 'inventory', $adjustment, null, $data, actor: $user);
            $this->notifier->holders(Permission::ApproveInventoryAdjustment, "{$user->name} requested a stock adjustment for {$product->name}.", route('admin.inventory.adjustments.index'), $user);

            return $adjustment;
        });
    }

    public function decideAdjustment(InventoryAdjustment $adjustment, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($adjustment, $approver, $approve) {
            $adjustment = InventoryAdjustment::with('product')->lockForUpdate()->findOrFail($adjustment->id);
            ApprovalGuard::check($adjustment, $adjustment->requested_by, $approver);

            if ($approve) {
                $change = $adjustment->quantity_change;
                $movement = $change > 0
                    ? $this->add($adjustment->product, $change, 'adjustment', $adjustment, $approver, $adjustment->reason)
                    : $this->remove($adjustment->product, -$change, 'adjustment', $adjustment, $approver, $adjustment->reason);
                $adjustment->fill([
                    'quantity_before' => $movement->balance_after - $change,
                    'quantity_after' => $movement->balance_after,
                    'applied_at' => now(),
                ]);
            }

            $adjustment->fill(['status' => $approve ? 'applied' : 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()])->save();
            $this->audit->record($approve ? 'adjustment.applied' : 'adjustment.rejected', 'inventory', $adjustment, ['status' => 'pending'], $adjustment->only(['status', 'quantity_before', 'quantity_after']), actor: $approver);
            $this->notifier->user($adjustment->requested_by, "Your stock adjustment for {$adjustment->product->name} was ".($approve ? 'approved.' : 'rejected.'), route('admin.inventory.adjustments.index'));
        });
    }

    private function lockStock(Product $product): InventoryStock
    {
        InventoryStock::firstOrCreate(['product_id' => $product->id]);

        return InventoryStock::where('product_id', $product->id)->lockForUpdate()->firstOrFail();
    }

    private function record(Product $product, int $change, int $balance, string $type, Model $reference, User $user, ?string $reason, ?InventoryBatch $batch): InventoryMovement
    {
        return InventoryMovement::create([
            'product_id' => $product->id,
            'inventory_batch_id' => $batch?->id,
            'performed_by' => $user->id,
            'movement_type' => $type,
            'reference_type' => class_basename($reference),
            'reference_id' => $reference->getKey(),
            'quantity_change' => $change,
            'balance_after' => $balance,
            'unit_cost' => $batch ? $batch->unit_cost : $product->cost_price,
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
