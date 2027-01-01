<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['refund_number', 'sale_id', 'requested_by', 'approved_by', 'transaction_authorization_id', 'refund_amount', 'refund_method', 'reason', 'status', 'refunded_at'])]
class Refund extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['refund_amount' => 'decimal:2', 'refunded_at' => 'datetime'];
    }

    /** @return HasMany<RefundItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RefundItem::class);
    }
}
