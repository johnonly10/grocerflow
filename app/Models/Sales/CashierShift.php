<?php

namespace App\Models\Sales;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['shift_number', 'cashier_id', 'opening_cash', 'expected_cash', 'closing_cash', 'cash_sales', 'non_cash_sales', 'refund_total', 'cash_variance', 'status', 'opened_at', 'closed_at', 'closing_notes'])]
class CashierShift extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'opening_cash' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'closing_cash' => 'decimal:2',
            'cash_sales' => 'decimal:2',
            'non_cash_sales' => 'decimal:2',
            'refund_total' => 'decimal:2',
            'cash_variance' => 'decimal:2',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
