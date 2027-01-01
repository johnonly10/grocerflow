@extends('layouts.customer')
@section('title', 'Home')

@push('scripts')
    @vite('resources/js/shared/barcode.js')
@endpush

@section('content')
    <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" />
    <div class="row g-4">
        @can('view-own-loyalty')
            <div class="col-lg-5">
                <x-customer.member-card :$profile />
                <p class="text-secondary mt-2">Show this to the cashier before you pay to earn points.</p>
                <a class="gf-action" href="{{ route('customer.vouchers.index') }}"><i class="bi bi-ticket-perforated" aria-hidden="true"></i>Use points for a voucher</a>
            </div>
        @endcan
        <div class="col-lg-7">
            <x-shared.cards.panel title="Recent purchases" flush>
                @if ($purchases->isEmpty())
                    <x-shared.empty-state icon="bag" message="Purchases made with your card will appear here." />
                @else
                    <x-shared.table caption="Recent purchases" :headers="['Date', 'Receipt', 'Items' => 'text-end', 'Total' => 'text-end']">
                        @foreach ($purchases as $sale)
                            <tr>
                                <td class="text-nowrap">{{ $sale->sold_at->format('M j, Y') }}</td>
                                <td>{{ $sale->sale_number }}</td>
                                <td class="text-end gf-number">{{ $sale->items_sum_quantity }}</td>
                                <td class="text-end gf-number">{{ Number::currency((float) $sale->total_amount) }}</td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
        </div>
    </div>
@endsection
