@extends('layouts.admin')
@section('title', $purchaseRequest->request_number)

@section('content')
    <x-shared.page-header :title="$purchaseRequest->request_number" :description="'Requested by '.$purchaseRequest->requester->name.' on '.$purchaseRequest->requested_at->format('F j, Y')">
        <x-shared.badges.status :status="$purchaseRequest->status" />
        <x-shared.decision-form :action="route('admin.purchase-requests.decide', $purchaseRequest)" permission="review-purchase-request" :requester="$purchaseRequest->requested_by" :pending="$purchaseRequest->status === 'pending'" :subject="$purchaseRequest->request_number" />
        @if ($purchaseRequest->status === 'approved' && auth()->user()->can('manage-purchase-orders'))
            <a class="btn btn-sm btn-primary" href="{{ route('admin.purchase-orders.create', ['request' => $purchaseRequest->id]) }}">Create order</a>
        @endif
    </x-shared.page-header>
    @if ($purchaseRequest->reason)
        <p class="gf-prewrap">{{ $purchaseRequest->reason }}</p>
    @endif
    @if ($purchaseRequest->reviewer)
        <p class="text-secondary">{{ ucfirst($purchaseRequest->status === 'rejected' ? 'rejected' : 'approved') }} by {{ $purchaseRequest->reviewer->name }} on {{ $purchaseRequest->reviewed_at->format('F j, Y') }}.</p>
    @endif
    <x-shared.list :items="$purchaseRequest->items" caption="Requested products" :headers="['Product', 'Quantity' => 'text-end', 'Estimated cost' => 'text-end']" empty="No products.">
        @foreach ($purchaseRequest->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-end gf-number">{{ $item->requested_quantity }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $item->estimated_unit_cost) }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
