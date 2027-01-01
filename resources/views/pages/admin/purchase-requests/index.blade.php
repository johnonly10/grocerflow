@extends('layouts.admin')
@section('title', 'Purchase requests')

@section('content')
    <x-shared.page-header title="Purchase requests">
        @can('create-purchase-request')
            <a class="btn btn-primary" href="{{ route('admin.purchase-requests.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>New request</a>
        @endcan
    </x-shared.page-header>
    <x-shared.list :items="$requests" icon="card-checklist" caption="Purchase requests" :headers="['Request', 'Requested by', 'Products' => 'text-end', 'Status']" empty="No purchase requests yet.">
        @foreach ($requests as $request)
            <tr>
                <td><a href="{{ route('admin.purchase-requests.show', $request) }}">{{ $request->request_number }}</a><br><small class="text-secondary">{{ $request->requested_at->format('M j, Y') }}</small></td>
                <td>{{ $request->requester->name }}</td>
                <td class="text-end gf-number">{{ $request->items_count }}</td>
                <td><x-shared.badges.status :status="$request->status" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
