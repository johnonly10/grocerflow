<?php

namespace App\Models\Loyalty;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'minimum_points', 'points_multiplier', 'benefits', 'is_active'])]
class MembershipTier extends Model
{
    public static function forLifetimePoints(int $points): ?self
    {
        return self::where('is_active', true)->where('minimum_points', '<=', $points)->orderByDesc('minimum_points')->first();
    }
}
