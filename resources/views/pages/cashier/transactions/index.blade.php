@extends('layouts.cashier')
@section('title', 'Past sales')

@section('content')
    <x-shared.page-header title="Past sales" />
    <x-shared.search-form placeholder="Search your sales, or enter a full sale number" />
    <x-shared.cards.panel flush>
        @if ($sales->isEmpty())
            <x-shared.empty-state icon="receipt" message="No sales found." />
        @else
            <x-shared.table caption="Past sales" :headers="['Sale', 'Time', 'Items' => 'text-end', 'Payment', 'Total' => 'text-end', 'Status']">
                @foreach ($sales as $sale)
                    <tr>
                        <td><a href="{{ route($sale->cashier_id === auth()->id() ? 'cashier.transactions.show' : 'cashier.transactions.refund', $sale) }}">{{ $sale->sale_number }}</a></td>
                        <td class="text-nowrap">{{ $sale->sold_at->format('M j, g:i A') }}</td>
                        <td class="text-end gf-number">{{ $sale->items_sum_quantity }}</td>
                        <td>{{ $sale->payments->map(fn ($payment) => $payment->payment_method->label())->join(', ') }}</td>
                        <td class="text-end gf-number">{{ Number::currency((float) $sale->total_amount) }}</td>
                        <td><x-shared.badges.status :status="$sale->status" /></td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
    <div class="mt-3">{{ $sales->links() }}</div>
@endsection
