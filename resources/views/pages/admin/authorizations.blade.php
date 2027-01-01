@extends('layouts.admin')
@section('title', 'Refunds and voids')

@section('content')
    <x-shared.page-header title="Refunds and voids" description="Money, stock and points change when you approve." />
    <x-shared.list :items="$authorizations" icon="arrow-counterclockwise" caption="Refund and void requests" :headers="['Sale', 'Request', 'Amount' => 'text-end', 'Requested by', 'Status', 'Actions' => 'text-end']" empty="No requests yet.">
        @foreach ($authorizations as $authorization)
            <tr>
                <td>@can('view-sales-reports')<a href="{{ route('admin.sales.show', $authorization->sale) }}">{{ $authorization->sale->sale_number }}</a>@else{{ $authorization->sale->sale_number }}@endcan</td>
                <td>
                    <div class="fw-medium">{{ ucfirst($authorization->action_type) }}</div>
                    @foreach ($authorization->refund?->items ?? [] as $item)
                        <div class="small">{{ $item->quantity }} × {{ $item->saleItem->product_name }} ({{ $item->restock_disposition === 'restock' ? 'back to stock' : 'discarded' }})</div>
                    @endforeach
                    <small class="text-secondary text-break">{{ $authorization->reason }}</small>
                </td>
                <td class="text-end gf-number">{{ Number::currency((float) $authorization->amount) }}</td>
                <td>{{ $authorization->requester->name }}<br><small class="text-secondary">{{ $authorization->created_at->format('M j, g:i A') }}</small></td>
                <td><x-shared.badges.status :status="$authorization->status" /></td>
                <td class="text-end text-nowrap"><x-shared.decision-form :action="route('admin.authorizations.decide', $authorization)" :permission="'approve-'.$authorization->action_type" :requester="$authorization->requested_by" :pending="$authorization->status === 'pending'" :subject="$authorization->action_type.' of '.$authorization->sale->sale_number" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
