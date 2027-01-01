@extends('layouts.admin')
@section('title', 'Products')

@section('content')
    <x-shared.page-header title="Products">
        @can('update-products')
            <a class="btn btn-outline-secondary" href="{{ route('admin.catalogue.index', 'categories') }}">Categories</a>
            <a class="btn btn-outline-secondary" href="{{ route('admin.catalogue.index', 'brands') }}">Brands</a>
        @endcan
        @can('manage-prices')
            <a class="btn btn-outline-secondary" href="{{ route('admin.products.wholesale.index') }}">Wholesale prices</a>
        @endcan
        @can('create-products')
            <a class="btn btn-primary" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add product</a>
        @endcan
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by name, SKU or barcode" />
    <x-shared.cards.panel flush>
        @if ($products->isEmpty())
            <x-shared.empty-state icon="basket" message="No products found." />
        @else
            <x-shared.table caption="Products" :headers="['Product', 'Category', 'Price' => 'text-end', 'Available' => 'text-end', 'Status', 'Actions' => 'text-end']">
                @foreach ($products as $product)
                    <tr>
                        <td><div class="fw-medium">{{ $product->name }}</div><small class="text-secondary">{{ $product->sku }}, {{ $product->unit_of_measure }}{{ $product->is_basic_good ? ', basic good' : '' }}</small></td>
                        <td>{{ $product->category?->name ?? 'None' }}</td>
                        <td class="text-end gf-number">{{ Number::currency((float) $product->selling_price) }}</td>
                        <td class="text-end gf-number">{{ $product->availableQuantity() }}</td>
                        <td><x-shared.badges.status :status="$product->is_active ? 'active' : 'inactive'" /></td>
                        <td class="text-end text-nowrap">
                            @can('update-products')
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.products.edit', $product) }}" aria-label="Edit {{ $product->name }}">Edit</a>
                            @endcan
                            @can('archive-products')
                                <form class="d-inline" method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Archive {{ $product->name }}? It can no longer be sold." data-confirm-button="Archive">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" aria-label="Archive {{ $product->name }}">Archive</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
    <div class="mt-3">{{ $products->links() }}</div>
@endsection
