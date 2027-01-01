<?php

namespace App\Models\Loyalty;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['loyalty_account_id', 'sale_id', 'voucher_claim_id', 'performed_by', 'transaction_type', 'points_change', 'balance_after', 'reference_number', 'description', 'occurred_at'])]
class LoyaltyTransaction extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
