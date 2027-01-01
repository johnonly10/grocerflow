<?php

namespace App\Models\Inventory;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'goods_receipt_item_id', 'batch_number', 'manufactured_at', 'expires_at', 'quantity_received', 'quantity_remaining', 'unit_cost', 'status'])]
class InventoryBatch extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['manufactured_at' => 'date', 'expires_at' => 'date', 'unit_cost' => 'decimal:2'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
