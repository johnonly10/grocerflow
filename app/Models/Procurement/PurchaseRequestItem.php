<?php

namespace App\Models\Procurement;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['purchase_request_id', 'product_id', 'requested_quantity', 'estimated_unit_cost'])]
class PurchaseRequestItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['estimated_unit_cost' => 'decimal:2'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
