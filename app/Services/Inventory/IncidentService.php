<?php

namespace App\Services\Inventory;

use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\Inventory\InventoryIncident;
use App\Models\Product\Product;
use App\Models\User;
use App\Services\Shared\ApprovalGuard;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Notifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Reported, verified, then approved. Stock changes only on approval. */
class IncidentService
{
    public function __construct(private InventoryService $inventory, private AuditLogger $audit, private Notifier $notifier) {}

    /**
     * @param  array{incident_type: string, location?: string|null, description: string, occurred_at: string, items: list<array{product_id: int, quantity: int}>}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function report(User $user, array $data, array $photos): InventoryIncident
    {
        return DB::transaction(function () use ($user, $data, $photos) {
            $products = Product::findMany(array_column($data['items'], 'product_id'))->keyBy('id');
            $items = array_map(fn (array $item) => [
                'product_id' => $item['product_id'],
                'quantity_affected' => $item['quantity'],
                'unit_cost' => $products[$item['product_id']]->cost_price,
                'estimated_loss' => bcmul($products[$item['product_id']]->cost_price, (string) $item['quantity'], 2),
                'disposition' => 'write_off',
            ], $data['items']);

            $incident = InventoryIncident::create([
                'incident_number' => DocumentNumber::make('INC'),
                'reported_by' => $user->id,
                'incident_type' => $data['incident_type'],
                'location' => $data['location'] ?? null,
                'description' => $data['description'],
                'occurred_at' => $data['occurred_at'],
                'status' => 'pending',
                'estimated_loss' => array_reduce($items, fn (string $sum, array $item) => bcadd($sum, $item['estimated_loss'], 2), '0'),
            ]);
            $incident->items()->createMany($items);

            foreach ($photos as $photo) {
                $incident->attachments()->create([
                    'uploaded_by' => $user->id,
                    'file_path' => $photo->store('incidents', 'local'),
                    'original_name' => mb_substr($photo->getClientOriginalName(), 0, 255),
                    'mime_type' => $photo->getMimeType(),
                    'file_size' => $photo->getSize(),
                ]);
            }

            $this->audit->record('incident.reported', 'inventory', $incident, null, ['type' => $incident->incident_type, 'estimated_loss' => $incident->estimated_loss]);
            $this->notifier->holders(Permission::VerifyInventoryIncident, "{$user->name} reported a stock incident.", route('admin.incidents.show', $incident), $user);

            return $incident;
        });
    }

    public function verify(InventoryIncident $incident, User $user): void
    {
        DB::transaction(function () use ($incident, $user) {
            $incident = InventoryIncident::lockForUpdate()->findOrFail($incident->id);
            ApprovalGuard::check($incident, $incident->reported_by, $user);
            $incident->update(['status' => 'verified', 'verified_by' => $user->id, 'verified_at' => now()]);
            $this->audit->record('incident.verified', 'inventory', $incident);
            $this->notifier->holders(Permission::ApproveInventoryAdjustment, "Incident {$incident->incident_number} needs approval.", route('admin.incidents.show', $incident), $user);
        });
    }

    public function decide(InventoryIncident $incident, User $approver, bool $approve): void
    {
        DB::transaction(function () use ($incident, $approver, $approve) {
            $incident = InventoryIncident::with('items.product')->lockForUpdate()->findOrFail($incident->id);
            ApprovalGuard::check($incident, $incident->reported_by, $approver, ['pending', 'verified']);

            if ($approve && $incident->status !== 'verified') {
                throw new BusinessRuleException('Verify this incident before approving it.');
            }

            if ($approve) {
                foreach ($incident->items->sortBy('product_id') as $item) {
                    $this->inventory->remove($item->product, $item->quantity_affected, 'incident', $incident, $approver, ucfirst($incident->incident_type));
                }
            }

            $incident->update(['status' => $approve ? 'approved' : 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()]);
            $this->audit->record($approve ? 'incident.approved' : 'incident.rejected', 'inventory', $incident);
            $this->notifier->user($incident->reported_by, "Incident {$incident->incident_number} was {$incident->status}.", route('admin.incidents.show', $incident));
        });
    }
}
