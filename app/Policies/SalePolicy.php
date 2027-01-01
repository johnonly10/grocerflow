<?php

namespace App\Policies;

use App\Models\Sales\Sale;
use App\Models\User;

class SalePolicy
{
    /** The receipt names the customer, so only the cashier who made the sale, or who is handling its refund, sees it. */
    public function view(User $user, Sale $sale): bool
    {
        return $sale->cashier_id === $user->id || $sale->authorizations()->where('requested_by', $user->id)->exists();
    }
}
