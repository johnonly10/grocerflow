{{-- with-photo reserves room for a photo, so cards stay aligned on a shelf where only some products have one. --}}
@props(['product', 'withPhoto' => true])

<article class="gf-product-card">
    @if ($withPhoto)
        <div class="gf-product-photo">
            @if ($product->primaryImage)
                <img src="{{ Storage::disk('public')->url($product->primaryImage->path) }}" alt="" loading="lazy">
            @else
                <i class="bi bi-basket2" aria-hidden="true"></i>
            @endif
        </div>
    @endif
    <div class="gf-product-info">
        <h3 class="fs-6 mb-0">{{ $product->name }}</h3>
        <p class="small text-secondary mb-3">{{ $product->unit_of_measure }}</p>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-auto">
            <span class="gf-product-price gf-number">{{ Number::currency((float) $product->selling_price) }}</span>
            <x-shared.badges.status :status="$product->availableQuantity() < 1 ? 'out_of_stock' : 'in_stock'" />
        </div>
    </div>
</article>
