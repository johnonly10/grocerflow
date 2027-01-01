@extends('layouts.admin')
@section('title', 'Stock counts')

@section('content')
    <x-shared.page-header title="Stock counts" description="Compare the shelf with the system.">
        @can('record-inventory-count')
            <a class="btn btn-primary" href="{{ route('admin.counts.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>New count</a>
        @endcan
    </x-shared.page-header>
    <x-shared.list :items="$counts" icon="clipboard-check" caption="Stock counts" :headers="['Count', 'Counted by', 'Products' => 'text-end', 'Status']" empty="No counts yet.">
        @foreach ($counts as $count)
            <tr>
                <td><a href="{{ route('admin.counts.show', $count) }}">{{ $count->checklist_number }}</a><br><small class="text-secondary">{{ $count->counted_at->format('M j, Y, g:i A') }}</small></td>
                <td>{{ $count->creator->name }}</td>
                <td class="text-end gf-number">{{ $count->items_count }}</td>
                <td><x-shared.badges.status :status="$count->status" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
