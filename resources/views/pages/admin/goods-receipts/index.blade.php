@extends('layouts.admin')
@section('title', 'Deliveries')

@section('content')
    <x-shared.page-header title="Deliveries" description="Open an approved order to receive its goods.">
        <a class="btn btn-outline-secondary" href="{{ route('admin.purchase-orders.index') }}">Purchase orders</a>
    </x-shared.page-header>
    <x-shared.list :items="$receipts" icon="box-arrow-in-down" caption="Deliveries" :headers="['Delivery', 'Supplier', 'Order', 'Received by']" empty="No deliveries yet.">
        @foreach ($receipts as $receipt)
            <tr>
                <td><a href="{{ route('admin.goods-receipts.show', $receipt) }}">{{ $receipt->receipt_number }}</a><br><small class="text-secondary">{{ $receipt->received_at->format('M j, Y, g:i A') }}</small></td>
                <td>{{ $receipt->purchaseOrder->supplier->name }}</td>
                <td><a href="{{ route('admin.purchase-orders.show', $receipt->purchaseOrder) }}">{{ $receipt->purchaseOrder->po_number }}</a></td>
                <td>{{ $receipt->receiver->name }}</td>
            </tr>
        @endforeach
    </x-shared.list>
    <x-shared.list class="mt-4" title="Latest returns to suppliers" :items="$returns" caption="Supplier returns" :headers="['Return', 'Supplier', 'Reason', 'Value' => 'text-end']" empty="Nothing has been returned.">
        @foreach ($returns as $return)
            <tr>
                <td>@if ($return->goods_receipt_id)<a href="{{ route('admin.goods-receipts.show', $return->goods_receipt_id) }}">{{ $return->return_number }}</a>@else{{ $return->return_number }}@endif<br><small class="text-secondary">{{ $return->returned_at->format('M j, Y') }} by {{ $return->processor->name }}</small></td>
                <td>{{ $return->supplier->name }}</td>
                <td class="text-break">{{ $return->reason }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $return->total_value) }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
