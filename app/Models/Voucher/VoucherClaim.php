<?php

namespace App\Models\Voucher;

use App\Models\Loyalty\CustomerProfile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['claim_number', 'voucher_id', 'customer_profile_id', 'loyalty_transaction_id', 'voucher_token_hash', 'status', 'claimed_at', 'expires_at'])]
#[Hidden(['voucher_token_hash'])]
class VoucherClaim extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['claimed_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    /** The code the customer shows. It is derived from the app key, so the database only holds its hash. */
    public static function codeFor(string $claimNumber): string
    {
        return 'V'.strtoupper(substr(hash_hmac('sha256', $claimNumber, config('app.key')), 0, 15));
    }

    public function code(): string
    {
        return self::codeFor($this->claim_number);
    }

    public function isUsable(): bool
    {
        return $this->status === 'claimed' && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** @return BelongsTo<Voucher, $this> */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /** @return BelongsTo<CustomerProfile, $this> */
    public function customerProfile(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class);
    }
}
