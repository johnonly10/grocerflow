<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['expense_number', 'expense_category_id', 'recorded_by', 'approved_by', 'description', 'amount', 'payment_method', 'reference_number', 'expense_date', 'status', 'approved_at'])]
class Expense extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'expense_date' => 'date', 'approved_at' => 'datetime'];
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
