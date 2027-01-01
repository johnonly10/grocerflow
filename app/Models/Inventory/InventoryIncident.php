<?php

namespace App\Models\Inventory;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['incident_number', 'reported_by', 'verified_by', 'approved_by', 'incident_type', 'location', 'description', 'occurred_at', 'status', 'estimated_loss', 'verified_at', 'approved_at'])]
class InventoryIncident extends Model
{
    public const TYPES = ['damage', 'expired', 'theft', 'spillage', 'other'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'verified_at' => 'datetime', 'approved_at' => 'datetime', 'estimated_loss' => 'decimal:2'];
    }

    /** @return HasMany<InventoryIncidentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryIncidentItem::class);
    }

    /** @return HasMany<InventoryIncidentAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(InventoryIncidentAttachment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
