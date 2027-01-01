<?php

namespace App\Models\Loyalty;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Change balances only through LoyaltyService so that every change has a ledger entry. */
#[Fillable(['customer_profile_id'])]
class LoyaltyAccount extends Model
{
    /** @return HasMany<LoyaltyTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }
}
