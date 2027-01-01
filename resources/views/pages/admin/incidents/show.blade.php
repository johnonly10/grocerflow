@extends('layouts.admin')
@section('title', $incident->incident_number)

@section('content')
    <x-shared.page-header :title="$incident->incident_number" :description="ucfirst($incident->incident_type).', '.$incident->occurred_at->format('F j, Y, g:i A').($incident->location ? ', '.$incident->location : '')">
        <x-shared.badges.status :status="$incident->status" />
        @if ($incident->status === 'pending' && $incident->reported_by !== auth()->id() && auth()->user()->can('verify-inventory-incident'))
            <form method="POST" action="{{ route('admin.incidents.verify', $incident) }}">
                @csrf
                @method('PATCH')
                <button class="btn btn-sm btn-primary">Mark as verified</button>
            </form>
        @endif
        <x-shared.decision-form :action="route('admin.incidents.decide', $incident)" permission="approve-inventory-adjustment" :requester="$incident->reported_by" :pending="$incident->status === 'verified'" :subject="$incident->incident_number" />
    </x-shared.page-header>
    <p class="gf-prewrap">{{ $incident->description }}</p>
    <p class="text-secondary">Reported by {{ $incident->reporter->name }}.</p>
    <x-shared.list :items="$incident->items" caption="Affected products" :headers="['Product', 'Quantity' => 'text-end', 'Loss at cost' => 'text-end']" empty="No products.">
        @foreach ($incident->items as $item)
            <tr>
                <td>{{ $item->product->name }}</td>
                <td class="text-end gf-number">{{ $item->quantity_affected }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $item->estimated_loss) }}</td>
            </tr>
        @endforeach
    </x-shared.list>
    @if ($incident->attachments->isNotEmpty())
        <h2 class="mt-4 mb-3">Photos</h2>
        <div class="row g-3">
            @foreach ($incident->attachments as $attachment)
                @php($url = route('admin.incidents.attachment', [$incident, $attachment]))
                <div class="col-6 col-md-3"><a href="{{ $url }}"><img class="gf-thumbnail" src="{{ $url }}" alt="{{ $attachment->original_name }}"></a></div>
            @endforeach
        </div>
    @endif
@endsection
