<?php

namespace App\Models\Procurement;

use App\Models\Supplier\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['po_number', 'purchase_request_id', 'supplier_id', 'created_by', 'approved_by', 'order_date', 'expected_delivery_date', 'status', 'subtotal', 'total_amount', 'notes', 'approved_at'])]
class PurchaseOrder extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['order_date' => 'date', 'expected_delivery_date' => 'date', 'approved_at' => 'datetime', 'subtotal' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    /** @return HasMany<PurchaseOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /** @return HasMany<GoodsReceipt, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
