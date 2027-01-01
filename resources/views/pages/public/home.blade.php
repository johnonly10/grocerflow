@extends('layouts.public')
@section('title', 'Everyday groceries')

@section('content')
    <section class="gf-hero">
        <div class="container py-5">
            <div class="row align-items-center gy-5 py-lg-4">
                <div class="col-lg-7">
                    <h1>{{ $hero?->title ?: 'Check the shelf before you leave home.' }}</h1>
                    <p class="fs-5 text-secondary mt-3">{{ $hero?->content ?: "See today's prices and what is in stock at the store. Members earn points on every qualifying purchase." }}</p>
                    <form class="gf-hero-search mt-4" method="GET" action="{{ route('public.grocery') }}" role="search">
                        <div class="gf-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input class="form-control form-control-lg" type="search" name="search" maxlength="100" placeholder="Rice, eggs, coffee" aria-label="Search for a product">
                        </div>
                        <button class="btn btn-primary btn-lg">Find it</button>
                    </form>
                    <p class="mt-3 mb-0"><a href="{{ route('public.grocery') }}">See all groceries</a>@guest<span class="mx-2">or</span><a href="{{ route('register') }}">become a member</a>@endguest</p>
                </div>
                <div class="col-lg-5">
                    <section class="gf-aisle-sign" aria-labelledby="aisles-title">
                        <h2 id="aisles-title">Aisles</h2>
                        @forelse ($categories as $category)
                            <a class="gf-aisle" href="{{ route('public.grocery', ['category' => $category->slug]) }}">
                                {{ $category->name }} <span class="gf-number">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                            </a>
                        @empty
                            <p>Aisles will appear here once products are added.</p>
                        @endforelse
                    </section>
                </div>
            </div>
        </div>
    </section>
    @if ($banners->isNotEmpty())
        <section class="container pt-4" aria-label="Announcements">
            <div class="row g-3">
                @foreach ($banners as $banner)
                    <div class="col-md">
                        @if ($banner->link_url)
                            <a href="{{ $banner->link_url }}"><img class="gf-banner" src="{{ Storage::disk('public')->url($banner->image_path) }}" alt="{{ $banner->title }}"></a>
                        @else
                            <img class="gf-banner" src="{{ Storage::disk('public')->url($banner->image_path) }}" alt="{{ $banner->title }}">
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    @if ($promotions->isNotEmpty())
        <section class="container pt-5">
            <h2 class="gf-section-title mb-3">Promotions</h2>
            <div class="row g-3">
                @foreach ($promotions as $promotion)
                    <div class="col-md-6 flex-md-grow-1">
                        <article class="gf-promotion">
                            @if ($promotion->image_path)
                                <img src="{{ Storage::disk('public')->url($promotion->image_path) }}" alt="" loading="lazy">
                            @endif
                            <div>
                                <h3 class="fs-5 mb-1">{{ $promotion->title }}</h3>
                                <p class="mb-0 gf-prewrap">{{ $promotion->description }}</p>
                                @if ($promotion->ends_at)
                                    <p class="small mb-0 mt-1">Until {{ $promotion->ends_at->format('F j') }}</p>
                                @endif
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <section class="container pt-5">
        <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
            <h2 class="gf-section-title mb-0">Featured</h2>
            <a href="{{ route('public.grocery') }}">See all groceries</a>
        </div>
        <div class="row g-3">
            @forelse ($featuredProducts as $product)
                <div class="col-6 col-md-4 col-lg-3"><x-public.product-card :$product :with-photo="$featuredProducts->contains(fn ($item) => $item->primaryImage)" /></div>
            @empty
                <x-shared.empty-state icon="basket" message="No featured products right now." />
            @endforelse
        </div>
    </section>
@endsection
