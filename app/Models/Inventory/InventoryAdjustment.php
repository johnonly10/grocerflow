<?php

namespace App\Models\Inventory;

use App\Models\Product\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['adjustment_number', 'product_id', 'requested_by', 'approved_by', 'quantity_change', 'quantity_before', 'quantity_after', 'unit_cost', 'adjustment_type', 'status', 'reason', 'approved_at', 'applied_at'])]
class InventoryAdjustment extends Model
{
    public const TYPES = ['opening_stock', 'count_correction', 'damage', 'expired', 'other'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'applied_at' => 'datetime', 'unit_cost' => 'decimal:2'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
