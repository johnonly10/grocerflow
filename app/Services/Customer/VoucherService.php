<?php

namespace App\Services\Customer;

use App\Exceptions\BusinessRuleException;
use App\Models\Loyalty\CustomerProfile;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Models\Voucher\Voucher;
use App\Models\Voucher\VoucherClaim;
use App\Models\Voucher\VoucherRedemption;
use App\Services\Shared\AuditLogger;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;

class VoucherService
{
    private const FIXED_AFTER_CLAIM = ['discount_type', 'discount_value', 'minimum_spend'];

    public function __construct(private LoyaltyService $loyalty, private AuditLogger $audit) {}

    /** @param array<string, mixed> $data */
    public function save(Voucher $voucher, array $data): Voucher
    {
        return DB::transaction(function () use ($voucher, $data) {
            $voucher = $voucher->exists ? Voucher::lockForUpdate()->findOrFail($voucher->id) : $voucher;
            $old = $voucher->exists ? $voucher->getOriginal() : null;
            $claimed = $voucher->exists ? $voucher->claims()->count() : 0;
            $voucher->fill($data);

            if ($claimed > 0 && $voucher->isDirty(self::FIXED_AFTER_CLAIM)) {
                throw new BusinessRuleException('Customers already claimed this voucher, so its discount cannot change. Create a new voucher instead.');
            }

            $total = $data['total_quantity'] ?? null;
            $voucher->remaining_quantity = $total === null ? null : max(0, $total - $claimed);
            $voucher->save();
            $this->audit->record($old ? 'voucher.updated' : 'voucher.created', 'vouchers', $voucher, $old ? Arr::only($old, array_keys($data)) : null, $data);

            return $voucher;
        });
    }

    public function claim(CustomerProfile $profile, Voucher $voucher): VoucherClaim
    {
        return DB::transaction(function () use ($profile, $voucher) {
            $voucher = Voucher::available()->lockForUpdate()->find($voucher->id) ?? throw new BusinessRuleException('This voucher is no longer available.');

            if ($voucher->per_customer_limit && $voucher->claims()->where('customer_profile_id', $profile->id)->count() >= $voucher->per_customer_limit) {
                throw new BusinessRuleException('You have already claimed this voucher as often as allowed.');
            }

            $number = DocumentNumber::make('CLM');
            $claim = VoucherClaim::create([
                'claim_number' => $number,
                'voucher_id' => $voucher->id,
                'customer_profile_id' => $profile->id,
                'voucher_token_hash' => hash('sha256', VoucherClaim::codeFor($number)),
                'status' => 'claimed',
                'claimed_at' => now(),
                'expires_at' => $voucher->expires_at,
            ]);

            if ($voucher->points_required > 0) {
                $claim->update(['loyalty_transaction_id' => $this->loyalty->spendOnVoucher($profile, $claim, $voucher->points_required)->id]);
            }

            if ($voucher->remaining_quantity !== null) {
                $voucher->decrement('remaining_quantity');
            }

            return $claim;
        });
    }

    /** Find a claim by the code the customer shows, and check that it can be used. Goods at the wholesale price do not count in the amount. */
    public function findUsable(string $code, string $regularAmount, bool $lock = false): VoucherClaim
    {
        $claim = VoucherClaim::with('voucher')->where('voucher_token_hash', hash('sha256', strtoupper(trim($code))))->when($lock, fn ($query) => $query->lockForUpdate())->first();

        if (! $claim?->isUsable()) {
            throw new BusinessRuleException('This voucher code is not valid, was already used, or has expired.');
        }

        if (bccomp($regularAmount, '0', 2) === 0) {
            throw new BusinessRuleException('Vouchers cannot be used on wholesale prices. Clear the voucher code to continue.');
        }

        if (bccomp($regularAmount, $claim->voucher->minimum_spend, 2) < 0) {
            throw new BusinessRuleException('This voucher needs a purchase of at least '.Number::currency((float) $claim->voucher->minimum_spend).'. Goods at the wholesale price do not count.');
        }

        return $claim;
    }

    public function discount(VoucherClaim $claim, string $subtotal): string
    {
        $voucher = $claim->voucher;
        $discount = $voucher->discount_type === 'percent' ? Money::share($subtotal, $voucher->discount_value, 100) : $voucher->discount_value;

        return bccomp($discount, $subtotal, 2) > 0 ? $subtotal : $discount;
    }

    /** Must run inside the sale's transaction, on a locked claim. */
    public function redeem(VoucherClaim $claim, Sale $sale, User $cashier): void
    {
        $claim->update(['status' => 'redeemed']);
        VoucherRedemption::create(['voucher_claim_id' => $claim->id, 'redeemed_by' => $cashier->id, 'sale_id' => $sale->id, 'redeemed_at' => now()]);
    }

    /** A voided sale never happened, so its voucher can be used again. A refund does not return the voucher. */
    public function releaseFromVoidedSale(Sale $sale): void
    {
        foreach (VoucherRedemption::with('claim')->where('sale_id', $sale->id)->get() as $redemption) {
            $redemption->claim->update(['status' => 'claimed']);
            $this->audit->record('voucher.released', 'vouchers', $redemption->claim, $redemption->only(['voucher_claim_id', 'redeemed_by', 'sale_id', 'redeemed_at']));
            $redemption->delete();
        }
    }
}
