<?php

namespace App\Models\Loyalty;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_profile_id', 'membership_tier_id', 'status', 'joined_at', 'expires_at'])]
class Membership extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['joined_at' => 'date', 'expires_at' => 'date'];
    }

    /** @return BelongsTo<MembershipTier, $this> */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(MembershipTier::class, 'membership_tier_id');
    }

    public function isCurrent(): bool
    {
        return $this->status === 'active' && ($this->expires_at === null || $this->expires_at->endOfDay()->isFuture());
    }
}
