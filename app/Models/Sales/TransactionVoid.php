<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_id', 'requested_by', 'approved_by', 'transaction_authorization_id', 'reason', 'status', 'voided_at'])]
class TransactionVoid extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['voided_at' => 'datetime'];
    }
}
