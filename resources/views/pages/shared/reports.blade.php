@extends($layout)
@section('title', 'Reports')

@section('content')
    <x-shared.page-header title="Reports" :description="$from->format('M j, Y').' to '.$to->format('M j, Y')">
        <button type="button" class="btn btn-outline-secondary" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print</button>
    </x-shared.page-header>
    <form method="GET" class="row g-2 align-items-start gf-no-print">
        <div class="col-6 col-md-auto"><x-shared.forms.input name="from" label="From" type="date" :value="$from->toDateString()" /></div>
        <div class="col-6 col-md-auto"><x-shared.forms.input name="to" label="To" type="date" :value="$to->toDateString()" /></div>
        <div class="col-auto"><span class="form-label d-none d-md-block">&nbsp;</span><button class="btn btn-primary mb-3">Show</button></div>
    </form>
    <div class="card gf-stats mb-3">
        <x-shared.cards.stat label="Sales after refunds" :value="Number::currency((float) $summary['revenue'])" />
        <x-shared.cards.stat label="Transactions" :value="$summary['transactions']" />
        <x-shared.cards.stat label="Refunds" :value="Number::currency((float) $summary['refunds'])" />
        <x-shared.cards.stat label="Discounts given" :value="Number::currency((float) $summary['discounts'])" />
    </div>
    <x-shared.cards.panel title="Sales per day" class="mb-3">
        <x-shared.charts.revenue :data="$dailyRevenue" label="Sales per day" />
    </x-shared.cards.panel>
    <x-shared.cards.panel title="Wholesale and regular sales" class="mb-3" flush>
        <x-shared.table caption="Wholesale and regular sales" :headers="['Price', 'Units sold' => 'text-end', 'Sales' => 'text-end', 'Refunds' => 'text-end', 'After refunds' => 'text-end']">
            @foreach ($byPrice as $price => $row)
                <tr>
                    <td>{{ ucfirst($price) }}</td>
                    <td class="text-end gf-number">{{ $row['units'] }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $row['sales']) }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $row['refunds']) }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $row['revenue']) }}</td>
                </tr>
            @endforeach
        </x-shared.table>
    </x-shared.cards.panel>
    @if ($profit)
        <x-shared.cards.panel title="Profit" class="mb-3">
            <dl class="row gf-receipt-width mb-0">
                @foreach (['revenue' => 'Sales after refunds', 'tax' => 'Less tax', 'cost_of_goods' => 'Less cost of goods sold', 'losses' => 'Less stock lost to incidents', 'expenses' => 'Less approved expenses'] as $key => $label)
                    <dt class="col-7 fw-normal">{{ $label }}</dt>
                    <dd class="col-5 text-end gf-number">{{ Number::currency((float) $profit[$key]) }}</dd>
                @endforeach
                <dt class="col-7 border-top pt-2">Profit</dt>
                <dd class="col-5 border-top pt-2 text-end fw-semibold gf-number">{{ Number::currency((float) $profit['profit']) }}</dd>
            </dl>
        </x-shared.cards.panel>
        <x-shared.cards.panel title="Profit on wholesale and regular sales" class="mb-3" flush>
            <x-shared.table caption="Profit on wholesale and regular sales" :headers="['Price', 'Sales after refunds' => 'text-end', 'Less tax' => 'text-end', 'Less cost of goods' => 'text-end', 'Profit' => 'text-end']">
                @foreach ($profitByPrice as $price => $row)
                    <tr>
                        <td>{{ ucfirst($price) }}</td>
                        @foreach (['revenue', 'tax', 'cost_of_goods', 'profit'] as $key)
                            <td @class(['text-end gf-number', 'fw-semibold' => $key === 'profit'])>{{ Number::currency((float) $row[$key]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </x-shared.table>
            <p class="small text-secondary card-footer bg-transparent mb-0">Before stock lost to incidents and expenses, which cannot be split between the two.</p>
        </x-shared.cards.panel>
    @endif
    @php($amounts = ['sales' => 'Sales before refunds', 'refunds' => 'Refunds', ...($profit ? ['tax' => 'Less tax', 'cost_of_goods' => 'Less cost of goods', 'profit' => 'Profit'] : [])])
    @foreach ([['Products sold at wholesale', $wholesaleProducts, 'Nothing was sold at a wholesale price in this period.'], ['Top products', $topProducts, 'No products were sold in this period.']] as [$title, $products, $empty])
        <x-shared.list :items="$products" :$title :caption="$title" :headers="['Product', 'Units' => 'text-end', ...array_fill_keys(array_values($amounts), 'text-end')]" :$empty icon="basket" class="mb-3">
            @foreach ($products as $product)
                <tr>
                    <td>{{ $product['name'] }}</td>
                    <td class="text-end gf-number">{{ $product['units'] }}</td>
                    @foreach (array_keys($amounts) as $key)
                        <td @class(['text-end gf-number', 'fw-semibold' => $key === 'profit'])>{{ Number::currency((float) $product[$key]) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-shared.list>
    @endforeach
@endsection
