<?php

namespace App\Models\Loyalty;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'spend_amount', 'points_awarded', 'is_active', 'starts_at', 'ends_at'])]
class LoyaltyRule extends Model
{
    public static function current(): ?self
    {
        return self::where('is_active', true)
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderByDesc('id')
            ->first();
    }
}
