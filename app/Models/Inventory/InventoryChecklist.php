<?php

namespace App\Models\Inventory;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['checklist_number', 'created_by', 'reviewed_by', 'status', 'counted_at', 'notes', 'submitted_at', 'reviewed_at'])]
class InventoryChecklist extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['counted_at' => 'datetime', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** @return HasMany<InventoryChecklistItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryChecklistItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
