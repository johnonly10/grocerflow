@extends('layouts.cashier')
@section('title', 'Home')

@section('content')
    @if (! $shift)
        <div class="gf-receipt-width">
            <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" description="Start your shift before you sell." />
            @can('manage-cashier-shift')
                <x-shared.cards.panel title="Start your shift" class="mb-4">
                    <form method="POST" action="{{ route('cashier.shift.open') }}">
                        @csrf
                        <x-shared.forms.input name="opening_cash" label="Cash in the drawer now (₱)" type="number" inputmode="decimal" step="0.01" min="0" class="form-control-lg" hint="Count the cash in the drawer, then type the total." required autofocus />
                        <button class="btn btn-primary btn-lg w-100">Start shift</button>
                    </form>
                </x-shared.cards.panel>
            @endcan
        </div>
    @else
        <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" :description="'Your shift started '.$shift->opened_at->format('M j, g:i A').'.'">
            @can('use-pos')
                <a class="btn btn-primary btn-lg" href="{{ route('cashier.pos.index') }}"><i class="bi bi-upc-scan" aria-hidden="true"></i>Start selling</a>
            @endcan
        </x-shared.page-header>
    @endif
    <div class="row g-3">
        <div class="col-lg-7">
            <x-shared.cards.panel title="Your latest sales" flush>
                @if ($recentSales->isEmpty())
                    <x-shared.empty-state icon="receipt" message="Your sales will appear here." />
                @else
                    <x-slot:actions><a href="{{ route('cashier.transactions.index') }}">All past sales</a></x-slot:actions>
                    <x-shared.table caption="Your latest sales" :headers="['Sale', 'Time', 'Total' => 'text-end']">
                        @foreach ($recentSales as $sale)
                            <tr>
                                <td><a href="{{ route('cashier.transactions.show', $sale) }}">{{ $sale->sale_number }}</a></td>
                                <td class="text-nowrap">{{ $sale->sold_at->format('M j, g:i A') }}</td>
                                <td class="text-end gf-number">{{ Number::currency((float) $sale->total_amount) }}</td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
        </div>
        @if ($shift)
            <div class="col-lg-5">
                <x-shared.cards.panel title="This shift" class="mb-3">
                    <dl class="row mb-0">
                        @foreach ([
                            'Sales made' => $shiftSaleCount,
                            'Cash in the drawer at the start' => Number::currency((float) $shift->opening_cash),
                            'Cash sales' => Number::currency((float) $shift->cash_sales),
                            'Card and e-wallet sales' => Number::currency((float) $shift->non_cash_sales),
                            ...($shift->refund_total > 0 ? ['Refunds' => Number::currency((float) $shift->refund_total)] : []),
                        ] as $label => $value)
                            <dt class="col-7 fw-normal text-secondary">{{ $label }}</dt>
                            <dd class="col-5 text-end fw-semibold gf-number">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </x-shared.cards.panel>
                @can('manage-cashier-shift')
                    <x-shared.cards.panel>
                        <details @if ($errors->any()) open @endif>
                            <summary>End your shift</summary>
                            <form class="mt-2" method="POST" action="{{ route('cashier.shift.close') }}" data-confirm="End this shift? You cannot open it again." data-confirm-button="End shift">
                                @csrf
                                @method('PATCH')
                                <x-shared.forms.input name="counted_cash" label="Cash in the drawer now (₱)" type="number" inputmode="decimal" step="0.01" min="0" hint="Count all the cash, including the cash you started with." required />
                                <x-shared.forms.textarea name="notes" label="Notes (optional)" rows="2" maxlength="1000" />
                                <button class="btn btn-primary">End shift</button>
                            </form>
                        </details>
                    </x-shared.cards.panel>
                @endcan
            </div>
        @endif
    </div>
@endsection
