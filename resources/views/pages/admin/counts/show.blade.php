@extends('layouts.admin')
@section('title', $count->checklist_number)

@section('content')
    <x-shared.page-header :title="$count->checklist_number" :description="'Counted by '.$count->creator->name.' on '.$count->counted_at->format('F j, Y, g:i A')">
        <x-shared.badges.status :status="$count->status" />
        <x-shared.decision-form :action="route('admin.counts.decide', $count)" permission="approve-inventory-adjustment" :requester="$count->created_by" :pending="$count->status === 'pending'" :subject="$count->checklist_number" />
    </x-shared.page-header>
    @if ($count->notes)
        <p class="gf-prewrap">{{ $count->notes }}</p>
    @endif
    <x-shared.list :items="$count->items" caption="Counted products" :headers="['Product', 'Expected' => 'text-end', 'Counted' => 'text-end', 'Difference' => 'text-end']" empty="No products.">
        @foreach ($count->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-end gf-number">{{ $item->expected_quantity }}</td>
                <td class="text-end gf-number">{{ $item->actual_quantity }}</td>
                <td class="text-end gf-number {{ $item->variance ? 'fw-semibold' : '' }}">{{ $item->variance ? sprintf('%+d', $item->variance) : 0 }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
