<?php

namespace App\Models\Sales;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['cashier_shift_id', 'closed_by', 'counted_cash', 'expected_cash', 'variance', 'payment_breakdown', 'notes', 'closed_at'])]
class CashierShiftClosing extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['payment_breakdown' => 'array', 'closed_at' => 'datetime'];
    }
}
