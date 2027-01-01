<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['refund_id', 'sale_item_id', 'quantity', 'refund_unit_amount', 'refund_amount', 'restock_disposition'])]
class RefundItem extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['refund_unit_amount' => 'decimal:2', 'refund_amount' => 'decimal:2'];
    }

    /** @return BelongsTo<SaleItem, $this> */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }
}
