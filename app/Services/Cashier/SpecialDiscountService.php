<?php

namespace App\Services\Cashier;

use App\Exceptions\BusinessRuleException;
use App\Models\Sales\RefundItem;
use App\Models\Sales\Sale;
use App\Models\Sales\SaleSpecialDiscount;
use App\Models\Sales\SpecialDiscountCard;
use App\Services\Shared\Money;
use App\Services\Shared\SettingService;
use Illuminate\Support\Facades\DB;

/**
 * The senior citizen and PWD discount on basic necessities and prime commodities,
 * from DTI-DA-DOE Joint Administrative Order 24-02. VAT still applies.
 */
class SpecialDiscountService
{
    public function __construct(private SettingService $settings) {}

    /**
     * @param  array{type: string, id_number: string, used_elsewhere?: string|null}  $holder
     * @param  bool  $lock  Inside a sale: keeps two tills from using the same allowance.
     */
    public function discount(array $holder, string $eligibleAmount, bool $lock = false): string
    {
        if (bccomp($eligibleAmount, '0', 2) === 0) {
            throw new BusinessRuleException('Nothing in this cart qualifies for the senior citizen or PWD discount.');
        }

        $settings = $this->settings->all();
        $used = bcadd($this->usedThisWeek($holder, $lock), (string) ($holder['used_elsewhere'] ?? '0'), 2);
        $left = bcsub($settings['special_discount_weekly_limit'], $used, 2);

        if (bccomp($left, '0', 2) <= 0) {
            throw new BusinessRuleException('This ID has no discount left this week.');
        }

        $discount = Money::share($eligibleAmount, $settings['special_discount_rate'], 100);

        return bccomp($discount, $left, 2) > 0 ? $left : $discount;
    }

    /**
     * Must run inside the sale's transaction, after discount() locked the card.
     *
     * @param  array{type: string, id_number: string, holder_name: string, used_elsewhere?: string|null}  $holder
     */
    public function record(Sale $sale, array $holder, string $eligibleAmount, string $discount): void
    {
        SaleSpecialDiscount::create([
            'sale_id' => $sale->id,
            'special_discount_card_id' => $this->card($holder)->value('id'),
            'holder_name' => $holder['holder_name'],
            'rate' => $this->settings->all()['special_discount_rate'],
            'eligible_amount' => $eligibleAmount,
            'used_elsewhere' => $holder['used_elsewhere'] ?? 0,
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Discount used at this store since Monday. Voided sales and refunded goods give their share back.
     *
     * @param  array{type: string, id_number: string}  $holder
     */
    private function usedThisWeek(array $holder, bool $lock): string
    {
        if ($lock) {
            DB::table('special_discount_cards')->insertOrIgnore([
                'discount_type' => $holder['type'], 'id_number' => SpecialDiscountCard::normalize($holder['id_number']), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $card = $this->card($holder)->when($lock, fn ($query) => $query->lockForUpdate())->first();

        if (! $card) {
            return '0';
        }

        // Locked as well: an ordinary read could miss a sale that another till finished while this one waited for the card.
        $discounts = SaleSpecialDiscount::where('special_discount_card_id', $card->id)->where('created_at', '>=', now()->startOfWeek())
            ->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $sales = Sale::with('items')->findMany($discounts->pluck('sale_id'))->keyBy('id');
        $refunded = RefundItem::whereIn('sale_item_id', $sales->flatMap->items->pluck('id'))
            ->whereIn('refund_id', DB::table('refunds')->where('status', 'completed')->select('id'))
            ->groupBy('sale_item_id')->selectRaw('sale_item_id, SUM(quantity) AS quantity')->pluck('quantity', 'sale_item_id');

        return $discounts->reduce(function (string $sum, SaleSpecialDiscount $discount) use ($sales, $refunded) {
            $sale = $sales->get($discount->sale_id);

            if ($sale?->status === 'voided') {
                return $sum;
            }

            $returned = collect($sale?->items)->reduce(fn (string $total, $item) => bcadd($total, Money::share($item->discount_amount, (int) ($refunded[$item->id] ?? 0), $item->quantity), 2), '0');

            return bcadd($sum, bcsub($discount->discount_amount, $returned, 2), 2);
        }, '0');
    }

    /** @param array{type: string, id_number: string} $holder */
    private function card(array $holder)
    {
        return SpecialDiscountCard::where('discount_type', $holder['type'])->where('id_number', SpecialDiscountCard::normalize($holder['id_number']));
    }
}
