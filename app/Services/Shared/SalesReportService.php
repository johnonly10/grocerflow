<?php

namespace App\Services\Shared;

use App\Models\Finance\Expense;
use App\Models\Inventory\InventoryMovement;
use App\Models\Product\Product;
use App\Models\Sales\Refund;
use App\Models\Sales\RefundItem;
use App\Models\Sales\Sale;
use App\Models\Sales\SaleItem;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/** Sales count on the day they were made and refunds on the day they were paid. Voided sales do not count. */
class SalesReportService
{
    /** @return array{revenue: string, refunds: string, tax: string, discounts: string, transactions: int} Revenue is after refunds. */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $row = $this->salesBetween($from, $to)->toBase()
            ->selectRaw('COALESCE(SUM(total_amount), 0) AS gross, COALESCE(SUM(tax_total), 0) AS tax, COALESCE(SUM(discount_total), 0) AS discounts, COUNT(*) AS transactions')->first();
        $refunds = (string) $this->refundsBetween($from, $to)->sum('refund_amount');

        return [
            'revenue' => bcsub((string) $row->gross, $refunds, 2),
            'refunds' => $refunds,
            'tax' => (string) $row->tax,
            'discounts' => (string) $row->discounts,
            'transactions' => (int) $row->transactions,
        ];
    }

    /**
     * Sales split by price. Regular is what remains of the summary, so both rows always add up to it.
     *
     * @param  array{revenue: string, refunds: string}  $summary  From summary() for the same dates.
     * @return array<string, array{units: int, sales: string, refunds: string, revenue: string}> Keyed by "wholesale" and "regular".
     */
    public function byPrice(CarbonInterface $from, CarbonInterface $to, array $summary): array
    {
        $items = SaleItem::whereIn('sale_id', $this->salesBetween($from, $to)->select('id'))->toBase()
            ->selectRaw('COALESCE(SUM(quantity), 0) AS units, COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN quantity ELSE 0 END), 0) AS wholesale_units, COALESCE(SUM(CASE WHEN is_wholesale = 1 THEN line_total ELSE 0 END), 0) AS wholesale_sales')->first();
        $sales = bcadd((string) $items->wholesale_sales, '0', 2);
        $refunds = bcadd((string) $this->refundedItems($from, $to)->whereRelation('saleItem', 'is_wholesale', true)->sum('refund_amount'), '0', 2);
        $revenue = bcsub($sales, $refunds, 2);

        return [
            'wholesale' => ['units' => (int) $items->wholesale_units, 'sales' => $sales, 'refunds' => $refunds, 'revenue' => $revenue],
            'regular' => [
                'units' => (int) $items->units - (int) $items->wholesale_units,
                'sales' => bcsub(bcadd($summary['revenue'], $summary['refunds'], 2), $sales, 2),
                'refunds' => bcsub($summary['refunds'], $refunds, 2),
                'revenue' => bcsub($summary['revenue'], $revenue, 2),
            ],
        ];
    }

    /** @return Collection<string, float> Revenue after refunds keyed by date, including days without sales. */
    public function dailyRevenue(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $sales = $this->salesBetween($from, $to)->toBase()->selectRaw('DATE(sold_at) AS day, SUM(total_amount) AS total')->groupBy('day')->pluck('total', 'day');
        $refunds = $this->refundsBetween($from, $to)->toBase()->selectRaw('DATE(refunded_at) AS day, SUM(refund_amount) AS total')->groupBy('day')->pluck('total', 'day');

        return collect(CarbonPeriod::create($from->toDateString(), $to->toDateString()))
            ->mapWithKeys(fn (CarbonInterface $day) => [$day->toDateString() => (float) ($sales[$day->toDateString()] ?? 0) - (float) ($refunds[$day->toDateString()] ?? 0)]);
    }

    /**
     * The products with the highest sales before refunds.
     *
     * @param  string|null  $tax  The tax from profit(), to add the profit.
     * @return Collection<int, array{name: string, units: int, sales: string, refunds: string, tax?: string, cost_of_goods?: string, profit?: string}> Keyed by product id.
     */
    public function topProducts(CarbonInterface $from, CarbonInterface $to, ?string $tax = null, int $limit = 10): Collection
    {
        return $this->products($from, $to, $tax, wholesaleOnly: false)->where('units', '>', 0)->take($limit);
    }

    /**
     * Every product sold or refunded at its wholesale price. Counts only the wholesale units.
     *
     * @param  string|null  $tax  The wholesale tax from profitByPrice(), to add the profit. The rows then add up to its wholesale row.
     * @return Collection<int, array{name: string, units: int, sales: string, refunds: string, tax?: string, cost_of_goods?: string, profit?: string}> Keyed by product id.
     */
    public function wholesaleProducts(CarbonInterface $from, CarbonInterface $to, ?string $tax = null): Collection
    {
        return $this->products($from, $to, $tax, wholesaleOnly: true);
    }

    /** @return Collection<int, array<string, string|int>> Highest sales first, then products that were only refunded. */
    private function products(CarbonInterface $from, CarbonInterface $to, ?string $tax, bool $wholesaleOnly): Collection
    {
        $sales = SaleItem::whereIn('sale_id', $this->salesBetween($from, $to)->select('id'))->when($wholesaleOnly, fn (Builder $query) => $query->where('is_wholesale', true))->toBase()
            ->groupBy('product_id')->selectRaw('product_id, SUM(quantity) AS units, SUM(line_total) AS total')->orderByDesc('total')->orderBy('product_id')->get()->keyBy('product_id');
        $refunds = $this->refundedItems($from, $to)->toBase()->join('sale_items', 'sale_items.id', '=', 'refund_items.sale_item_id')
            ->when($wholesaleOnly, fn (QueryBuilder $query) => $query->where('is_wholesale', true))
            ->groupBy('sale_items.product_id')->selectRaw('sale_items.product_id, SUM(refund_items.refund_amount) AS total')->pluck('total', 'product_id');
        $costs = $tax === null ? collect() : $this->goodsMovements($from, $to, $wholesaleOnly)
            ->groupBy('inventory_movements.product_id')->selectRaw('inventory_movements.product_id, SUM(-quantity_change * unit_cost) AS cost')->pluck('cost', 'product_id');
        $ids = $sales->keys()->concat($refunds->keys())->concat($costs->keys())->unique();
        $names = Product::withTrashed()->whereKey($ids)->pluck('name', 'id');

        $rows = $ids->mapWithKeys(fn (int $id) => [$id => [
            'name' => $names[$id],
            'units' => (int) ($sales[$id]->units ?? 0),
            'sales' => bcadd((string) ($sales[$id]->total ?? '0'), '0', 2),
            'refunds' => bcadd((string) ($refunds[$id] ?? '0'), '0', 2),
        ]]);

        if ($tax === null) {
            return $rows;
        }

        // Shares come from running totals, so they add up to the exact tax. Products with more refunds than sales carry none.
        $taxable = $rows->map(fn (array $row) => bccomp($row['sales'], $row['refunds'], 2) > 0 ? bcsub($row['sales'], $row['refunds'], 2) : '0.00');
        $total = $taxable->reduce(fn (string $sum, string $amount) => bcadd($sum, $amount, 2), '0.00');
        $running = $given = '0.00';

        return $rows->map(function (array $row, int $id) use ($tax, $costs, $taxable, $total, &$running, &$given) {
            $running = bcadd($running, $taxable[$id], 2);
            $share = bccomp($total, '0', 2) > 0 ? bcsub(Money::share($tax, $running, $total), $given, 2) : '0.00';
            $given = bcadd($given, $share, 2);
            $goods = bcadd((string) ($costs[$id] ?? '0'), '0', 2);

            return [...$row, 'tax' => $share, 'cost_of_goods' => $goods, 'profit' => bcsub(bcsub(bcsub($row['sales'], $row['refunds'], 2), $share, 2), $goods, 2)];
        });
    }

    /** @return Builder<RefundItem> */
    private function refundedItems(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return RefundItem::whereIn('refund_id', $this->refundsBetween($from, $to)->select('id'));
    }

    /** Stock sold, or returned from a sale. A sale has one line per product, so the sale and the product together find a wholesale line. */
    private function goodsMovements(CarbonInterface $from, CarbonInterface $to, bool $wholesaleOnly): QueryBuilder
    {
        return InventoryMovement::whereBetween('occurred_at', $this->range($from, $to))->whereIn('movement_type', ['sale', 'refund', 'void'])->toBase()
            ->when($wholesaleOnly, fn (QueryBuilder $query) => $query
                ->leftJoin('refunds', fn ($join) => $join->on('refunds.id', '=', 'inventory_movements.reference_id')->where('inventory_movements.reference_type', 'Refund'))
                ->whereExists(fn (QueryBuilder $query) => $query->from('sale_items')->where('is_wholesale', true)
                    ->whereColumn('sale_items.product_id', 'inventory_movements.product_id')
                    ->whereRaw('sale_items.sale_id = COALESCE(refunds.sale_id, inventory_movements.reference_id)')));
    }

    /**
     * Cost of goods uses the cost stored on each movement, so returned stock lowers it again.
     *
     * @return array{revenue: string, tax: string, cost_of_goods: string, losses: string, expenses: string, profit: string}
     */
    public function profit(CarbonInterface $from, CarbonInterface $to): array
    {
        $summary = $this->summary($from, $to);
        $costs = InventoryMovement::whereBetween('occurred_at', $this->range($from, $to))->whereIn('movement_type', ['sale', 'refund', 'void', 'incident'])
            ->toBase()->selectRaw("CASE WHEN movement_type = 'incident' THEN 'losses' ELSE 'goods' END AS kind, SUM(-quantity_change * unit_cost) AS cost")->groupBy('kind')->pluck('cost', 'kind');
        $goods = bcadd((string) ($costs['goods'] ?? '0'), '0', 2);
        $losses = bcadd((string) ($costs['losses'] ?? '0'), '0', 2);
        $expenses = (string) Expense::where('status', 'approved')->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount');
        $tax = $this->netTax($summary);

        return [
            'revenue' => $summary['revenue'],
            'tax' => $tax,
            'cost_of_goods' => $goods,
            'losses' => $losses,
            'expenses' => $expenses,
            'profit' => array_reduce([$tax, $goods, $losses, $expenses], fn (string $left, string $cost) => bcsub($left, $cost, 2), $summary['revenue']),
        ];
    }

    /**
     * Profit before stock losses and expenses, which belong to neither kind of sale. Both rows always add up to profit().
     *
     * @param  array<string, array{revenue: string}>  $byPrice  From byPrice() for the same dates.
     * @param  array{revenue: string, tax: string, cost_of_goods: string}  $profit  From profit() for the same dates.
     * @return array<string, array{revenue: string, tax: string, cost_of_goods: string, profit: string}> Keyed by "wholesale" and "regular".
     */
    public function profitByPrice(CarbonInterface $from, CarbonInterface $to, array $byPrice, array $profit): array
    {
        $revenue = $byPrice['wholesale']['revenue'];
        // Tax is stored per sale, so each kind carries its share of what was sold.
        $tax = match (true) {
            bccomp($revenue, '0', 2) <= 0 => '0.00',
            bccomp($revenue, $profit['revenue'], 2) >= 0 => $profit['tax'],
            default => Money::share($profit['tax'], $revenue, $profit['revenue']),
        };
        $goods = bcadd((string) $this->goodsMovements($from, $to, wholesaleOnly: true)->selectRaw('COALESCE(SUM(-quantity_change * unit_cost), 0) AS cost')->value('cost'), '0', 2);

        return array_map(fn (array $row) => [...$row, 'profit' => bcsub(bcsub($row['revenue'], $row['tax'], 2), $row['cost_of_goods'], 2)], [
            'wholesale' => ['revenue' => $revenue, 'tax' => $tax, 'cost_of_goods' => $goods],
            'regular' => ['revenue' => $byPrice['regular']['revenue'], 'tax' => bcsub($profit['tax'], $tax, 2), 'cost_of_goods' => bcsub($profit['cost_of_goods'], $goods, 2)],
        ]);
    }

    /** @param array{revenue: string, refunds: string, tax: string} $summary Tax falls in step with refunds. */
    private function netTax(array $summary): string
    {
        $gross = bcadd($summary['revenue'], $summary['refunds'], 2);

        return bccomp($gross, '0', 2) > 0 && bccomp($summary['revenue'], '0', 2) > 0 ? Money::share($summary['tax'], $summary['revenue'], $gross) : '0.00';
    }

    /** @return array{CarbonInterface, CarbonInterface} */
    private function range(CarbonInterface $from, CarbonInterface $to): array
    {
        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }

    /** @return Builder<Sale> */
    private function salesBetween(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Sale::query()->whereIn('status', ['completed', 'refunded'])->whereBetween('sold_at', $this->range($from, $to));
    }

    /** @return Builder<Refund> */
    private function refundsBetween(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Refund::query()->where('status', 'completed')->whereBetween('refunded_at', $this->range($from, $to));
    }
}
