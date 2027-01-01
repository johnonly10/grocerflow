<?php

namespace App\Services\Cashier;

use App\Enums\PaymentMethod;
use App\Enums\SpecialDiscountType;
use App\Exceptions\BusinessRuleException;
use App\Models\Loyalty\CustomerProfile;
use App\Models\Product\Product;
use App\Models\Sales\Sale;
use App\Models\User;
use App\Models\Voucher\VoucherClaim;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;
use App\Services\Inventory\InventoryService;
use App\Services\Shared\DocumentNumber;
use App\Services\Shared\Money;
use App\Services\Shared\SettingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private ShiftService $shifts,
        private InventoryService $inventory,
        private LoyaltyService $loyalty,
        private VoucherService $vouchers,
        private SpecialDiscountService $specialDiscounts,
        private SettingService $settings,
    ) {}

    /**
     * Record the sale, payment, stock movements, voucher, shift totals and points together.
     * Prices always come from the database, never from the browser.
     *
     * @param  array{request_key: string, items: list<array{product_id: int, quantity: int}>, expected_total: string, payment_method: string, amount_tendered?: string|null, provider_reference?: string|null, member_number?: string|null, voucher_code?: string|null, special_discount?: array<string, mixed>|null}  $data
     */
    public function checkout(User $cashier, array $data): Sale
    {
        return DB::transaction(function () use ($cashier, $data) {
            $shift = $this->shifts->lockOpenShift($cashier);

            // A retried request returns the sale that already exists. The shift lock makes this check safe.
            if ($existing = Sale::where('request_key', $data['request_key'])->where('cashier_id', $cashier->id)->first()) {
                return $existing;
            }

            [$products, $lines, $subtotal] = $this->cart($data);
            [$discount, $claim, $special, $eligibleIds] = $this->resolveDiscount($products, $lines, $data, lock: true);
            $total = bcsub($subtotal, $discount, 2);

            if (bccomp($total, (string) $data['expected_total'], 2) !== 0) {
                throw new BusinessRuleException('A price or discount changed while this cart was open. If the total stays the same, clear the cart and scan the items again.');
            }

            $method = PaymentMethod::from($data['payment_method']);
            $paid = $method === PaymentMethod::Cash ? (string) $data['amount_tendered'] : $total;

            if (bccomp($paid, $total, 2) < 0) {
                throw new BusinessRuleException('The cash received is less than the total.');
            }

            $profile = filled($data['member_number'] ?? null)
                ? CustomerProfile::where('member_number', $data['member_number'])->firstOrFail()
                : $claim?->customerProfile;

            if ($claim && $profile->id !== $claim->customer_profile_id) {
                throw new BusinessRuleException('This voucher belongs to another member.');
            }

            // Shelf prices include tax, so tax is the part of the total that it makes up.
            $taxRate = $this->settings->all()['tax_rate'];

            $sale = Sale::create([
                'sale_number' => DocumentNumber::make('SALE'),
                'request_key' => $data['request_key'],
                'cashier_id' => $cashier->id,
                'cashier_shift_id' => $shift->id,
                'customer_id' => $profile?->user_id,
                'status' => 'completed',
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'tax_total' => Money::share($total, $taxRate, bcadd('100', $taxRate, 2)),
                'total_amount' => $total,
                'amount_paid' => $paid,
                'change_amount' => bcsub($paid, $total, 2),
                'sold_at' => now(),
            ]);
            $sale->items()->createMany($this->spreadDiscount($lines, $eligibleIds, $discount)->values()->all());
            $sale->payments()->create([
                'payment_method' => $method,
                'provider_reference' => $data['provider_reference'] ?? null,
                'amount' => $total,
                'status' => 'completed',
                'paid_at' => now(),
            ]);

            foreach ($lines as $productId => $line) {
                $this->inventory->remove($products[$productId], $line['quantity'], 'sale', $sale, $cashier, includeExpired: false);
            }

            if ($claim) {
                $this->vouchers->redeem($claim, $sale, $cashier);
            }

            if ($special) {
                $this->specialDiscounts->record($sale, $special, $this->sum($lines->only($eligibleIds)), $discount);
            }

            $shift->update($method === PaymentMethod::Cash
                ? ['cash_sales' => bcadd($shift->cash_sales, $total, 2), 'expected_cash' => bcadd($shift->expected_cash, $total, 2)]
                : ['non_cash_sales' => bcadd($shift->non_cash_sales, $total, 2)]);

            if ($profile) {
                $this->loyalty->earnFromSale($profile, $sale);
            }

            return $sale;
        }, attempts: 3);
    }

    /**
     * The discount this cart would get, for the point of sale screen.
     *
     * @param  array{items: list<array{product_id: int, quantity: int}>, voucher_code?: string|null, special_discount?: array<string, mixed>|null}  $data
     * @return array{name: string, discount: string}
     */
    public function quote(array $data): array
    {
        [$products, $lines, $subtotal] = $this->cart($data);
        [$discount, $claim, $special] = $this->resolveDiscount($products, $lines, $data);
        $name = $special ? SpecialDiscountType::from($special['type'])->label().' discount' : (string) $claim?->voucher->name;

        if (filled($data['voucher_code'] ?? null) && filled($data['special_discount'] ?? null)) {
            $name .= $special ? ' (higher than the voucher, which stays unused)' : ' (higher than the senior citizen or PWD discount)';
        }

        return ['name' => $name, 'discount' => $discount];
    }

    /**
     * The senior citizen and PWD discount is taken off the regular price, so basic goods keep that price when it is asked for.
     *
     * @param  array{items: list<array{product_id: int, quantity: int}>, special_discount?: array<string, mixed>|null}  $data
     * @return array{Collection<int, Product>, Collection<int, array<string, mixed>>, string} Products and sale lines keyed by product id in id order, and the subtotal.
     */
    private function cart(array $data): array
    {
        $quantities = collect($data['items'])->pluck('quantity', 'product_id')->map(fn ($quantity) => (int) $quantity)->sortKeys();
        $products = Product::active()->findMany($quantities->keys())->keyBy('id');

        if ($products->count() !== $quantities->count()) {
            throw new BusinessRuleException('An item in the cart is no longer for sale. Remove it and try again.');
        }

        $unitPrices = $quantities->map(fn (int $quantity, int $productId) => filled($data['special_discount'] ?? null) && $products[$productId]->is_basic_good
            ? $products[$productId]->selling_price
            : $products[$productId]->unitPrice($quantity));
        $lines = $quantities->map(fn (int $quantity, int $productId) => [
            'product_id' => $productId,
            'product_name' => $products[$productId]->name,
            'sku' => $products[$productId]->sku,
            'quantity' => $quantity,
            'unit_price' => $unitPrices[$productId],
            'is_wholesale' => $unitPrices[$productId] !== $products[$productId]->selling_price,
            'unit_cost' => $products[$productId]->cost_price,
            'discount_amount' => '0.00',
            'line_total' => bcmul($unitPrices[$productId], (string) $quantity, 2),
        ]);

        return [$products, $lines, $this->sum($lines)];
    }

    /**
     * Discounts are never combined. The customer gets the higher one, and a voucher that was not used stays valid.
     * A voucher covers only goods at the regular price, never goods at the wholesale price.
     * The special discount is refused when the wholesale price it gives up is worth more.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, array<string, mixed>>  $lines
     * @param  array<string, mixed>  $data
     * @return array{string, VoucherClaim|null, array<string, mixed>|null, list<int>} The discount, where it comes from, and the product ids it covers.
     */
    private function resolveDiscount(Collection $products, Collection $lines, array $data, bool $lock = false): array
    {
        $special = $data['special_discount'] ?? null;
        $basicIds = $products->where('is_basic_good', true)->keys()->all();
        $specialDiscount = $special ? $this->specialDiscounts->discount($special, $this->sum($lines->only($basicIds)), $lock) : '0.00';
        $wholesaleSaving = $lines->reduce(fn (string $sum, array $line, int $productId) => bcadd($sum, bcmul(bcsub($line['unit_price'], $products[$productId]->unitPrice($line['quantity']), 2), (string) $line['quantity'], 2), 2), '0.00');
        $regularIds = $lines->reject(fn (array $line, int $productId) => $products[$productId]->isWholesale($line['quantity']))->keys()->all();
        $regularAmount = $this->sum($lines->only($regularIds));
        $claim = filled($data['voucher_code'] ?? null) ? $this->vouchers->findUsable($data['voucher_code'], $regularAmount, $lock) : null;
        $voucherDiscount = $claim ? $this->vouchers->discount($claim, $regularAmount) : '0.00';

        if (bccomp($wholesaleSaving, '0', 2) > 0 && bccomp($specialDiscount, bcadd($wholesaleSaving, $voucherDiscount, 2), 2) <= 0) {
            throw new BusinessRuleException('The wholesale price already saves as much or more. Clear the senior citizen or PWD discount to use it.');
        }

        return $special && bccomp($specialDiscount, $voucherDiscount, 2) >= 0
            ? [$specialDiscount, null, $special, $basicIds]
            : [$voucherDiscount, $claim, null, $regularIds];
    }

    /** @param Collection<int, array<string, mixed>> $lines */
    private function sum(Collection $lines): string
    {
        return $lines->reduce(fn (string $sum, array $line) => bcadd($sum, $line['line_total'], 2), '0.00');
    }

    /**
     * Give each covered line its share of the discount, so a refund returns what was really paid.
     * Shares come from running totals, so they always add up to the exact discount.
     *
     * @param  Collection<int, array<string, mixed>>  $lines
     * @param  list<int>  $coveredIds
     * @return Collection<int, array<string, mixed>>
     */
    private function spreadDiscount(Collection $lines, array $coveredIds, string $discount): Collection
    {
        if (bccomp($discount, '0', 2) === 0) {
            return $lines;
        }

        $covered = $this->sum($lines->only($coveredIds));
        $running = $given = '0.00';

        return $lines->map(function (array $line, int $productId) use ($coveredIds, $covered, $discount, &$running, &$given) {
            if (! in_array($productId, $coveredIds, true)) {
                return $line;
            }

            $running = bcadd($running, $line['line_total'], 2);
            $share = bcsub(Money::share($discount, $running, $covered), $given, 2);
            $given = bcadd($given, $share, 2);

            return [...$line, 'discount_amount' => $share, 'line_total' => bcsub($line['line_total'], $share, 2)];
        });
    }
}
