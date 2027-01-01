@extends('layouts.admin')
@section('title', $receipt->receipt_number)

@php($canReturn = auth()->user()->can('manage-supplier-returns') && $receipt->items->contains(fn ($item) => $item->batch?->quantity_remaining > 0))

@section('content')
    <x-shared.page-header :title="$receipt->receipt_number" :description="$receipt->purchaseOrder->supplier->name.', received '.$receipt->received_at->format('F j, Y').' by '.$receipt->receiver->name">
        <a class="btn btn-outline-secondary" href="{{ route('admin.purchase-orders.show', $receipt->purchaseOrder) }}">Order {{ $receipt->purchaseOrder->po_number }}</a>
    </x-shared.page-header>
    <x-shared.forms.errors />
    <form method="POST" action="{{ route('admin.goods-receipts.return', $receipt) }}" data-confirm="Return these goods? Stock goes down right away." data-confirm-button="Return goods">
        @csrf
        <x-shared.list :items="$receipt->items" caption="Received products" :headers="['Product', 'Accepted' => 'text-end', 'Rejected' => 'text-end', 'Batch', 'Left' => 'text-end', ...($canReturn ? ['Return'] : [])]" empty="No products.">
            @foreach ($receipt->items as $item)
                <tr>
                    <td>{{ $item->orderItem->product->name }}</td>
                    <td class="text-end gf-number">{{ $item->accepted_quantity }}</td>
                    <td class="text-end gf-number">{{ $item->rejected_quantity }}@if ($item->rejection_reason)<br><small class="text-secondary">{{ $item->rejection_reason }}</small>@endif</td>
                    <td>{{ $item->batch?->batch_number ?? 'None' }}@if ($item->batch?->expires_at)<br><small class="text-secondary">Expires {{ $item->batch->expires_at->format('M j, Y') }}</small>@endif</td>
                    <td class="text-end gf-number">{{ $item->batch?->quantity_remaining ?? 0 }}</td>
                    @if ($canReturn)
                        <td>
                            @if ($item->batch?->quantity_remaining > 0)
                                <input class="form-control form-control-sm gf-quantity" type="number" min="0" max="{{ $item->batch->quantity_remaining }}" name="quantities[{{ $item->batch->id }}]" value="{{ old("quantities.{$item->batch->id}") }}" aria-label="Return quantity of {{ $item->orderItem->product->name }}">
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
        </x-shared.list>
        @if ($canReturn)
            <x-shared.cards.panel title="Return to supplier" class="mt-3">
                <p class="text-secondary">Enter the quantities above, then the reason.</p>
                <x-shared.forms.input name="reason" label="Reason" maxlength="1000" required />
                <button class="btn btn-outline-danger">Return goods</button>
            </x-shared.cards.panel>
        @endif
    </form>
    @if ($returns->isNotEmpty())
        <x-shared.list class="mt-3" title="Returned" :items="$returns" caption="Returns of this delivery" :headers="['Return', 'Products', 'Reason', 'Value' => 'text-end']" empty="">
            @foreach ($returns as $return)
                <tr>
                    <td>{{ $return->return_number }}<br><small class="text-secondary">{{ $return->returned_at->format('M j, Y') }} by {{ $return->processor->name }}</small></td>
                    <td>{{ $return->items->map(fn ($item) => $item->quantity.' × '.$item->product->name)->join(', ') }}</td>
                    <td class="text-break">{{ $return->reason }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $return->total_value) }}</td>
                </tr>
            @endforeach
        </x-shared.list>
    @endif
@endsection
