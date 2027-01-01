@extends('layouts.admin')
@section('title', 'Sales')

@section('content')
    <x-shared.page-header title="Sales">
        <a class="btn btn-outline-secondary" href="{{ route('admin.sales.special-discounts') }}">Senior and PWD discounts</a>
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by sale number" />
    <x-shared.list :items="$sales" icon="receipt" caption="Sales" :headers="['Sale', 'Cashier', 'Payment', 'Total' => 'text-end', 'Status']" empty="No sales found.">
        @foreach ($sales as $sale)
            <tr>
                <td><a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->sale_number }}</a><br><small class="text-secondary">{{ $sale->sold_at->format('M j, Y, g:i A') }}</small></td>
                <td>{{ $sale->cashier->name }}</td>
                <td>{{ $sale->payments->map(fn ($payment) => $payment->payment_method->label())->join(', ') }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $sale->total_amount) }}</td>
                <td><x-shared.badges.status :status="$sale->status" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
