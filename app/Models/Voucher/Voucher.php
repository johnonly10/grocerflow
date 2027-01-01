<?php

namespace App\Models\Voucher;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;

#[Fillable(['code', 'name', 'description', 'discount_type', 'discount_value', 'minimum_spend', 'points_required', 'total_quantity', 'remaining_quantity', 'per_customer_limit', 'starts_at', 'expires_at', 'status'])]
class Voucher extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['discount_value' => 'decimal:2', 'minimum_spend' => 'decimal:2', 'starts_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('status', 'active')
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn (Builder $q) => $q->whereNull('remaining_quantity')->orWhere('remaining_quantity', '>', 0));
    }

    /** @return HasMany<VoucherClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class);
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percent' ? (float) $this->discount_value.'% off' : Number::currency((float) $this->discount_value).' off';
    }
}
