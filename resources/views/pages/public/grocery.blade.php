@extends('layouts.public')
@section('title', 'Groceries')

@section('content')
    <div class="container pt-4">
        <x-shared.page-header title="Groceries" description="Prices and stock at the store. Buy in person at the counter." />
        <x-shared.search-form placeholder="Search products">
            @if (request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
        </x-shared.search-form>
        <nav class="gf-chips mb-4" aria-label="Aisles">
            @foreach ([null => 'All aisles', ...$categories->pluck('name', 'slug')] as $slug => $name)
                <a href="{{ route('public.grocery', array_filter(['category' => $slug, 'search' => request('search')])) }}" @if ((string) request('category') === (string) $slug) aria-current="true" @endif>{{ $name }}</a>
            @endforeach
        </nav>
        <div class="row g-3 mb-4">
            @forelse ($products as $product)
                <div class="col-6 col-md-4 col-lg-3"><x-public.product-card :$product :with-photo="$products->contains(fn ($item) => $item->primaryImage)" /></div>
            @empty
                <x-shared.empty-state icon="search" message="No products match. Try another word or aisle." />
            @endforelse
        </div>
        {{ $products->links() }}
    </div>
@endsection
