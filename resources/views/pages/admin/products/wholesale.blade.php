@extends('layouts.admin')
@section('title', 'Wholesale prices')

@section('content')
    <x-shared.page-header title="Wholesale prices">
    </x-shared.page-header>
    <p class="text-secondary">The till charges the wholesale price for every unit once a cart has the quantity you set here. Vouchers do not apply to those units. Clear both fields to remove a wholesale price.</p>
    <x-shared.forms.errors />
    <x-shared.search-form placeholder="Search by name, SKU or barcode" />
    <x-shared.list :items="$products" caption="Wholesale prices" :headers="['Product', 'Cost' => 'text-end', 'Selling price' => 'text-end', 'Wholesale price (₱)', 'From quantity', 'Action' => 'text-end']" empty="No products found." icon="basket">
        @foreach ($products as $product)
            <tr>
                <td>
                    <div class="fw-medium">{{ $product->name }}</div>
                    <small class="text-secondary">{{ $product->sku }}, {{ $product->unit_of_measure }}</small>
                    @if ($product->wholesale_price !== null && ! $product->hasWholesalePrice())
                        <small class="d-block text-danger">Not used: it is no longer below the selling price.</small>
                    @endif
                </td>
                <td class="text-end gf-number">{{ Number::currency((float) $product->cost_price) }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $product->selling_price) }}</td>
                <td><input form="wholesale-{{ $product->id }}" class="form-control form-control-sm gf-number gf-table-input" name="wholesale_price" type="number" step="0.01" min="0.01" value="{{ $product->wholesale_price }}" aria-label="Wholesale price of {{ $product->name }}"></td>
                <td><input form="wholesale-{{ $product->id }}" class="form-control form-control-sm gf-number gf-table-input" name="wholesale_min_quantity" type="number" min="2" max="10000" value="{{ $product->wholesale_min_quantity }}" aria-label="Smallest wholesale quantity of {{ $product->name }}"></td>
                <td class="text-end">
                    <form id="wholesale-{{ $product->id }}" method="POST" action="{{ route('admin.products.wholesale.update', $product) }}">
                        @csrf
                        @method('PUT')
                        <button class="btn btn-sm btn-outline-secondary" aria-label="Save the wholesale price of {{ $product->name }}">Save</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
