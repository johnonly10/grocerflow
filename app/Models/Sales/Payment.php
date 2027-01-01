<?php

namespace App\Models\Sales;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['sale_id', 'payment_method', 'provider_reference', 'amount', 'status', 'paid_at'])]
class Payment extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payment_method' => PaymentMethod::class, 'amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }
}
