<?php

namespace App\Models\Procurement;

use App\Models\Inventory\InventoryBatch;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['goods_receipt_id', 'purchase_order_item_id', 'delivered_quantity', 'accepted_quantity', 'rejected_quantity', 'rejection_reason'])]
class GoodsReceiptItem extends Model
{
    /** @return BelongsTo<PurchaseOrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class, 'purchase_order_item_id');
    }

    /** @return HasOne<InventoryBatch, $this> */
    public function batch(): HasOne
    {
        return $this->hasOne(InventoryBatch::class);
    }
}
