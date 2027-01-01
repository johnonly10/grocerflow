<?php

namespace App\Models\Inventory;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['inventory_incident_id', 'product_id', 'quantity_affected', 'unit_cost', 'estimated_loss', 'disposition'])]
class InventoryIncidentItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_cost' => 'decimal:2', 'estimated_loss' => 'decimal:2'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
