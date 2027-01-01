<?php

namespace App\Models\Voucher;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['voucher_claim_id', 'redeemed_by', 'sale_id', 'redeemed_at'])]
class VoucherRedemption extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['redeemed_at' => 'datetime'];
    }

    /** @return BelongsTo<VoucherClaim, $this> */
    public function claim(): BelongsTo
    {
        return $this->belongsTo(VoucherClaim::class, 'voucher_claim_id');
    }
}
