<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sale_id', 'special_discount_card_id', 'holder_name', 'rate', 'eligible_amount', 'used_elsewhere', 'discount_amount'])]
class SaleSpecialDiscount extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['rate' => 'decimal:2', 'eligible_amount' => 'decimal:2', 'used_elsewhere' => 'decimal:2', 'discount_amount' => 'decimal:2'];
    }

    /** @return BelongsTo<SpecialDiscountCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(SpecialDiscountCard::class, 'special_discount_card_id');
    }

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
