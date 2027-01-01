@extends('layouts.admin')
@section('title', 'Home')

@section('content')
    <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" :description="'The store today, '.today()->format('l, F j').'.'" />
    <div class="card gf-stats mb-3">
        @if ($today)
            <x-shared.cards.stat icon="cash-stack" label="Sales today" :value="Number::currency((float) $today['revenue'])" :note="Number::currency($dailyRevenue->get(today()->subDay()->toDateString(), 0)).' yesterday'" />
            <x-shared.cards.stat icon="receipt" label="Transactions today" :value="$today['transactions']" :note="Number::currency((float) $today['refunds']).' refunded'" />
        @endif
        <x-shared.cards.stat icon="box-seam" label="Products to restock" :value="$lowStockCount" note="At or below the minimum" />
        <x-shared.cards.stat icon="check2-square" label="Waiting for you" :value="array_sum(array_column($waiting, 'count'))" note="Requests to decide" />
    </div>
    <x-shared.quick-actions :actions="[
        [route('admin.products.create'), 'plus-circle', 'Add a product', 'create-products'],
        [route('admin.counts.create'), 'clipboard-check', 'Count stock', 'record-inventory-count'],
        [route('admin.incidents.create'), 'exclamation-triangle', 'Report damage or loss', 'report-inventory-incident'],
        [route('admin.purchase-orders.create'), 'truck', 'Order from a supplier', 'manage-purchase-orders'],
        [route('admin.expenses.index'), 'wallet2', 'Record an expense', 'manage-expenses'],
    ]" />
    <div class="row g-3">
        <div class="col-xl-5 order-xl-2 d-flex flex-column gap-3">
            <x-shared.cards.panel title="Waiting for your decision" flush>
                @forelse ($waiting as $label => $item)
                    <a class="gf-task" href="{{ route($item['route']) }}">
                        <span class="flex-grow-1">{{ $label }}</span>
                        <span class="badge text-warning-emphasis bg-warning-subtle gf-number">{{ $item['count'] }}</span>
                        <i class="bi bi-chevron-right text-secondary" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="gf-all-clear"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Nothing is waiting for you.</p>
                @endforelse
            </x-shared.cards.panel>
            <x-shared.cards.panel :title="$lowStockCount ? 'Restock soon ('.$lowStockCount.')' : 'Restock soon'" flush class="flex-grow-1">
                @can('view-inventory')
                    @if ($lowStockCount)
                        <x-slot:actions><a href="{{ route('admin.inventory.index', ['low' => 1]) }}">View all</a></x-slot:actions>
                    @endif
                @endcan
                @if ($lowStockProducts->isEmpty())
                    <p class="gf-all-clear"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>Every product is above its minimum.</p>
                @else
                    <x-shared.table :stack="false" caption="Products at or below minimum stock" :headers="['Product', 'Left' => 'text-end', 'Minimum' => 'text-end']">
                        @foreach ($lowStockProducts as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td class="text-end gf-number fw-semibold">{{ $product->availableQuantity() }}</td>
                                <td class="text-end gf-number">{{ $product->minimum_stock }}</td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
        </div>
        @if ($dailyRevenue)
            <div class="col-xl-7 order-xl-1">
                <x-shared.cards.panel title="Sales in the last 14 days" class="h-100">
                    <x-slot:actions><a href="{{ route('admin.reports.index') }}">See reports</a></x-slot:actions>
                    <x-shared.charts.revenue :data="$dailyRevenue" label="Sales per day for the last 14 days" />
                </x-shared.cards.panel>
            </div>
        @endif
    </div>
@endsection
