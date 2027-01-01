<?php

namespace App\Models\Procurement;

use App\Models\Supplier\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['return_number', 'supplier_id', 'goods_receipt_id', 'processed_by', 'returned_at', 'status', 'reason', 'total_value'])]
class SupplierReturn extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['returned_at' => 'datetime', 'total_value' => 'decimal:2'];
    }

    /** @return HasMany<SupplierReturnItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SupplierReturnItem::class);
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** @return BelongsTo<GoodsReceipt, $this> */
    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /** @return BelongsTo<User, $this> */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
