<?php

namespace App\Models\Sales;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sale_id', 'product_id', 'product_name', 'sku', 'quantity', 'unit_price', 'is_wholesale', 'unit_cost', 'discount_amount', 'line_total'])]
class SaleItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_wholesale' => 'boolean', 'discount_amount' => 'decimal:2', 'unit_price' => 'decimal:2', 'unit_cost' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
