@extends('layouts.admin')
@section('title', 'New stock count')

@section('content')
    <x-shared.page-header title="New stock count" description="Enter what you see on the shelf, including expired stock. Leave a product empty to skip it." />
    <x-shared.forms.errors />
    <form method="GET" class="d-flex gap-2 mb-3">
        <select name="category" class="form-select w-auto" aria-label="Category">
            <option value="">All categories</option>
            @foreach ($categories as $id => $name)
                <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Show</button>
    </form>
    <form method="POST" action="{{ route('admin.counts.store') }}">
        @csrf
        <x-shared.list :items="$products" caption="Products to count" :headers="['Product', 'Counted']" empty="No products in this category.">
            @foreach ($products as $product)
                <tr>
                    <td><div class="fw-medium">{{ $product->name }}</div><small class="text-secondary">{{ $product->sku }}, {{ $product->unit_of_measure }}</small></td>
                    <td><input class="form-control gf-quantity" type="number" min="0" step="1" name="counts[{{ $product->id }}]" value="{{ old("counts.{$product->id}") }}" aria-label="Counted quantity of {{ $product->name }}"></td>
                </tr>
            @endforeach
        </x-shared.list>
        <div class="mt-3"><x-shared.forms.input name="notes" label="Notes" maxlength="1000" /></div>
        <button class="btn btn-primary">Send for approval</button>
    </form>
@endsection
