@extends('layouts.admin')
@section('title', 'Suppliers')

@section('content')
    <x-shared.page-header title="Suppliers">
        @can('manage-suppliers')
            <a class="btn btn-primary" href="{{ route('admin.suppliers.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add supplier</a>
        @endcan
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by name, code or contact" />
    <x-shared.list :items="$suppliers" icon="truck" caption="Suppliers" :headers="['Supplier', 'Contact', 'Orders' => 'text-end', 'Status', 'Actions' => 'text-end']" empty="No suppliers found.">
        @foreach ($suppliers as $supplier)
            <tr>
                <td><div class="fw-medium">{{ $supplier->name }}</div><small class="text-secondary">{{ $supplier->code }}</small></td>
                <td>{{ $supplier->contact_person }}<br><small class="text-secondary text-break">{{ implode(', ', array_filter([$supplier->phone, $supplier->email])) }}</small></td>
                <td class="text-end gf-number">{{ $supplier->purchase_orders_count }}</td>
                <td><x-shared.badges.status :status="$supplier->status" /></td>
                <td class="text-end">
                    @can('manage-suppliers')
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.suppliers.edit', $supplier) }}" aria-label="Edit {{ $supplier->name }}">Edit</a>
                    @endcan
                </td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
