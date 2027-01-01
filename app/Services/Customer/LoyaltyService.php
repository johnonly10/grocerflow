<?php

namespace App\Services\Customer;

use App\Exceptions\BusinessRuleException;
use App\Models\Loyalty\CustomerProfile;
use App\Models\Loyalty\LoyaltyAccount;
use App\Models\Loyalty\LoyaltyRule;
use App\Models\Loyalty\LoyaltyTransaction;
use App\Models\Loyalty\MembershipTier;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Models\Voucher\VoucherClaim;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use Illuminate\Support\Facades\DB;

/** Enrolls members and keeps the points ledger. The only place that changes points. */
class LoyaltyService
{
    public function __construct(private AuditLogger $audit) {}

    public function enroll(User $user): CustomerProfile
    {
        return DB::transaction(function () use ($user) {
            $profile = CustomerProfile::firstOrCreate(['user_id' => $user->id], ['member_number' => DocumentNumber::make('GF')]);
            $profile->membership()->firstOrCreate([], [
                'membership_tier_id' => MembershipTier::forLifetimePoints(0)?->id,
                'status' => 'active',
                'joined_at' => today(),
            ]);
            $profile->loyaltyAccount()->firstOrCreate([]);

            return $profile;
        });
    }

    /** Must run inside the sale's transaction. */
    public function earnFromSale(CustomerProfile $profile, Sale $sale): int
    {
        $rule = LoyaltyRule::current();
        $membership = $profile->membership()->with('tier')->first();

        if (! $rule || ! $membership?->isCurrent() || bccomp((string) $rule->spend_amount, '0', 2) <= 0) {
            return 0;
        }

        $steps = bcdiv((string) $sale->total_amount, (string) $rule->spend_amount, 0);
        $points = (int) bcmul(bcmul($steps, (string) $rule->points_awarded, 0), (string) ($membership->tier->points_multiplier ?? '1'), 0);

        if ($points > 0) {
            $this->post($this->lockAccount($profile), $points, 'earn', "Purchase {$sale->sale_number}", $sale->cashier_id, ['sale_id' => $sale->id], lifetime: true);
        }

        return $points;
    }

    /**
     * Take back points for the refunded part of a sale. Must run inside the refund's transaction.
     * The balance may go below zero when the points were already spent.
     */
    public function reverseFromSale(Sale $sale, string $totalRefunded, User $user): void
    {
        $entries = LoyaltyTransaction::where('sale_id', $sale->id)->get();
        $earned = (int) $entries->where('transaction_type', 'earn')->sum('points_change');

        if ($earned === 0 || bccomp($sale->total_amount, '0', 2) === 0) {
            return;
        }

        $due = (int) bcdiv(bcmul((string) $earned, $totalRefunded, 4), $sale->total_amount, 0);
        $points = $due + (int) $entries->where('transaction_type', 'reversal')->sum('points_change');

        if ($points > 0) {
            $account = LoyaltyAccount::lockForUpdate()->findOrFail($entries->first()->loyalty_account_id);
            $this->post($account, -$points, 'reversal', "Refund of {$sale->sale_number}", $user->id, ['sale_id' => $sale->id], lifetime: true);
        }
    }

    /** Must run inside the claim's transaction. */
    public function spendOnVoucher(CustomerProfile $profile, VoucherClaim $claim, int $points): LoyaltyTransaction
    {
        $account = $this->lockAccount($profile);

        if ($account->points_balance < $points) {
            throw new BusinessRuleException('You do not have enough points for this voucher.');
        }

        $account->lifetime_points_redeemed += $points;

        return $this->post($account, -$points, 'redeem', "Voucher {$claim->claim_number}", $profile->user_id, ['voucher_claim_id' => $claim->id]);
    }

    public function adjust(CustomerProfile $profile, int $points, string $reason, User $user): void
    {
        DB::transaction(function () use ($profile, $points, $reason, $user) {
            $account = $this->lockAccount($profile);

            if ($account->points_balance + $points < 0) {
                throw new BusinessRuleException('This would leave the member with fewer than zero points.');
            }

            $this->post($account, $points, 'adjustment', $reason, $user->id);
            $this->audit->record('points.adjusted', 'loyalty', $profile, null, ['points' => $points], $reason);
        });
    }

    private function lockAccount(CustomerProfile $profile): LoyaltyAccount
    {
        return LoyaltyAccount::where('customer_profile_id', $profile->id)->lockForUpdate()->firstOrFail();
    }

    /** @param array<string, int> $links Lifetime points decide the tier, so only purchases and refunds change them. */
    private function post(LoyaltyAccount $account, int $points, string $type, string $description, int $userId, array $links = [], bool $lifetime = false): LoyaltyTransaction
    {
        $account->points_balance += $points;

        if ($lifetime) {
            $account->lifetime_points_earned = max(0, $account->lifetime_points_earned + $points);
            DB::table('memberships')->where('customer_profile_id', $account->customer_profile_id)
                ->update(['membership_tier_id' => MembershipTier::forLifetimePoints($account->lifetime_points_earned)?->id, 'updated_at' => now()]);
        }

        $account->save();

        return LoyaltyTransaction::create([
            ...$links,
            'loyalty_account_id' => $account->id,
            'performed_by' => $userId,
            'transaction_type' => $type,
            'points_change' => $points,
            'balance_after' => $account->points_balance,
            'reference_number' => DocumentNumber::make('PTS'),
            'description' => $description,
            'occurred_at' => now(),
        ]);
    }
}
