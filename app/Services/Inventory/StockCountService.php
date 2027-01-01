<?php

namespace App\Services\Inventory;

use App\Enums\Permission;
use App\Models\Inventory\InventoryChecklist;
use App\Models\Inventory\InventoryStock;
use App\Models\User;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Notifier;
use Illuminate\Support\Facades\DB;

class StockCountService
{
    public function __construct(private InventoryService $inventory, private AuditLogger $audit, private Notifier $notifier) {}

    /** @param array{counts: array<int, int|null>, notes?: string|null} $data Counted quantities keyed by product id; empty means not counted. */
    public function submit(User $user, array $data): InventoryChecklist
    {
        return DB::transaction(function () use ($user, $data) {
            $counts = array_filter($data['counts'], fn ($count) => $count !== null && $count !== '');
            $expected = InventoryStock::whereIn('product_id', array_keys($counts))->pluck('quantity_on_hand', 'product_id');

            $checklist = InventoryChecklist::create([
                'checklist_number' => DocumentNumber::make('CNT'),
                'created_by' => $user->id,
                'status' => 'pending',
                'counted_at' => now(),
                'submitted_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
            $checklist->items()->createMany(collect($counts)->map(fn ($count, $productId) => [
                'product_id' => $productId,
                'expected_quantity' => $expected[$productId] ?? 0,
                'actual_quantity' => $count,
            ])->values()->all());

            $this->audit->record('count.submitted', 'inventory', $checklist, null, ['products' => count($counts)]);
            $this->notifier->holders(Permission::ApproveInventoryAdjustment, "{$user->name} submitted a stock count.", route('admin.counts.show', $checklist), $user);

            return $checklist;
        });
    }

    /** Applies the difference, not the counted number, so sales made after the count stay correct. */
    public function decide(InventoryChecklist $checklist, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($checklist, $approver, $approve) {
            $checklist = InventoryChecklist::with('items.product')->lockForUpdate()->findOrFail($checklist->id);
            ApprovalGuard::check($checklist, $checklist->created_by, $approver);

            if ($approve) {
                foreach ($checklist->items->where('variance', '!=', 0)->sortBy('product_id') as $item) {
                    $item->variance > 0
                        ? $this->inventory->add($item->product, $item->variance, 'count', $checklist, $approver, 'Stock count')
                        : $this->inventory->remove($item->product, -$item->variance, 'count', $checklist, $approver, 'Stock count');
                }
                InventoryStock::whereIn('product_id', $checklist->items->pluck('product_id'))->update(['last_counted_at' => $checklist->counted_at]);
            }

            $checklist->update(['status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $approver->id, 'reviewed_at' => now()]);
            $this->audit->record($approve ? 'count.approved' : 'count.rejected', 'inventory', $checklist);
            $this->notifier->user($checklist->created_by, "Stock count {$checklist->checklist_number} was {$checklist->status}.", route('admin.counts.show', $checklist));
        });
    }
}
