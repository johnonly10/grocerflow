@extends('layouts.admin')
@section('title', $order->po_number)

@php($canReceive = in_array($order->status, ['approved', 'partially_received'], true) && auth()->user()->can('receive-goods'))

@section('content')
    <x-shared.page-header :title="$order->po_number" :description="$order->supplier->name.', ordered '.$order->order_date->format('F j, Y').' by '.$order->creator->name">
        <x-shared.badges.status :status="$order->status" />
        <x-shared.decision-form :action="route('admin.purchase-orders.decide', $order)" permission="approve-purchase-order" :requester="$order->created_by" :pending="$order->status === 'pending'" :subject="$order->po_number" />
        <button type="button" class="btn btn-sm btn-outline-secondary" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print</button>
        @if (in_array($order->status, ['pending', 'approved', 'partially_received'], true) && auth()->user()->can('manage-purchase-orders'))
            <form method="POST" action="{{ route('admin.purchase-orders.close', $order) }}" data-confirm="Close this order? Nothing more can be received on it." data-confirm-button="Close order">
                @csrf
                @method('PATCH')
                <button class="btn btn-sm btn-outline-danger">{{ $order->status === 'partially_received' ? 'Close order' : 'Cancel order' }}</button>
            </form>
        @endif
    </x-shared.page-header>
    <x-shared.forms.errors />
    @if ($order->notes)
        <p class="gf-prewrap">{{ $order->notes }}</p>
    @endif
    <x-shared.list class="mb-3" :items="$order->items" caption="Ordered products" :headers="['Product', 'Ordered' => 'text-end', 'Received' => 'text-end', 'Unit cost' => 'text-end', 'Amount' => 'text-end']" empty="No products.">
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-end gf-number">{{ $item->ordered_quantity }}</td>
                <td class="text-end gf-number">{{ $item->received_quantity }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $item->unit_cost) }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $item->line_total) }}</td>
            </tr>
        @endforeach
        <tr>
            <th scope="row" colspan="4">Total</th>
            <td class="text-end gf-number fw-semibold">{{ Number::currency((float) $order->total_amount) }}</td>
        </tr>
    </x-shared.list>
    @if ($canReceive)
        <x-shared.cards.panel title="Receive a delivery" class="mb-3 gf-no-print">
            <form method="POST" action="{{ route('admin.purchase-orders.receive', $order) }}">
                @csrf
                @foreach ($order->items->filter(fn ($item) => $item->received_quantity < $item->ordered_quantity) as $item)
                    <fieldset class="border-bottom pb-3 mb-3">
                        <legend class="fs-6 fw-medium">{{ $item->product->name }} <span class="text-secondary fw-normal">({{ $item->ordered_quantity - $item->received_quantity }} on order)</span></legend>
                        <div class="row g-2">
                            @foreach (['accepted' => ['Accepted', 'number'], 'rejected' => ['Rejected', 'number'], 'batch_number' => ['Batch number', 'text'], 'expires_at' => ['Expiry date'.($item->product->track_expiration ? '' : ' (optional)'), 'date'], 'rejection_reason' => ['Why rejected', 'text']] as $field => [$label, $type])
                                <div class="col-6 col-md">
                                    <label class="form-label small" for="line-{{ $item->id }}-{{ $field }}">{{ $label }}</label>
                                    <input class="form-control" id="line-{{ $item->id }}-{{ $field }}" name="lines[{{ $item->id }}][{{ $field }}]" type="{{ $type }}" @if ($type === 'number') min="0" step="1" @endif @if ($field === 'accepted') max="{{ $item->ordered_quantity - $item->received_quantity }}" @endif value="{{ old("lines.{$item->id}.{$field}") }}">
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <div class="row">
                    <div class="col-sm-6"><x-shared.forms.input name="supplier_delivery_reference" label="Delivery receipt number" maxlength="100" /></div>
                    <div class="col-sm-6"><x-shared.forms.input name="notes" label="Notes" maxlength="1000" /></div>
                </div>
                <button class="btn btn-primary">Add to stock</button>
            </form>
        </x-shared.cards.panel>
    @endif
    <x-shared.list title="Deliveries" :items="$order->receipts" caption="Deliveries of this order" :headers="['Delivery', 'Received', 'By']" empty="Nothing has been received yet.">
        @foreach ($order->receipts as $receipt)
            <tr>
                <td><a href="{{ route('admin.goods-receipts.show', $receipt) }}">{{ $receipt->receipt_number }}</a></td>
                <td>{{ $receipt->received_at->format('M j, Y, g:i A') }}</td>
                <td>{{ $receipt->receiver->name }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
