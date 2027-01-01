@extends('layouts.admin')
@section('title', 'Purchase orders')

@section('content')
    <x-shared.page-header title="Purchase orders">
        @can('manage-purchase-orders')
            <a class="btn btn-primary" href="{{ route('admin.purchase-orders.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>New order</a>
        @endcan
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by order number or supplier" />
    <x-shared.list :items="$orders" icon="file-earmark-text" caption="Purchase orders" :headers="['Order', 'Supplier', 'Expected', 'Total' => 'text-end', 'Status']" empty="No purchase orders found.">
        @foreach ($orders as $order)
            <tr>
                <td><a href="{{ route('admin.purchase-orders.show', $order) }}">{{ $order->po_number }}</a><br><small class="text-secondary">{{ $order->order_date->format('M j, Y') }}</small></td>
                <td>{{ $order->supplier->name }}</td>
                <td class="text-nowrap">{{ $order->expected_delivery_date?->format('M j, Y') ?? 'Not set' }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $order->total_amount) }}</td>
                <td><x-shared.badges.status :status="$order->status" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
