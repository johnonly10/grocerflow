@push('scripts')
    @vite('resources/js/shared/barcode.js')
@endpush

<div class="row g-3 mt-1">
    <div class="col-lg-7">
        <x-shared.cards.panel title="Images">
            <div class="row g-3 mb-3">
                @forelse ($product->images as $image)
                    <div class="col-6 col-sm-4">
                        <img class="gf-thumbnail mb-2" src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text }}">
                        <div class="d-flex flex-wrap gap-1">
                            @if ($image->is_primary)
                                <span class="small text-secondary align-self-center">Main image</span>
                            @else
                                <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary">Make main</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" data-confirm="Remove this image?" data-confirm-button="Remove">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Remove</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-secondary">No images yet.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data">
                @csrf
                <x-shared.forms.input name="image" label="Add an image" type="file" accept=".jpg,.jpeg,.png,.webp" hint="JPG, PNG or WebP, up to 4 MB." required />
                <button class="btn btn-outline-primary">Upload</button>
            </form>
        </x-shared.cards.panel>
    </div>
    <div class="col-lg-5">
        <x-shared.cards.panel title="Shelf label">
            <div class="text-center gf-print-label">
                <div class="fw-semibold">{{ $product->name }}</div>
                <div class="fs-4 fw-semibold gf-number">{{ Number::currency((float) $product->selling_price) }}</div>
                <svg class="mw-100" data-barcode="{{ $product->barcode ?: $product->sku }}" role="img" aria-label="Barcode"></svg>
                <div class="small gf-number">{{ $product->barcode ?: $product->sku }}</div>
            </div>
            <button type="button" class="btn btn-outline-secondary mt-3" data-print-label><i class="bi bi-printer" aria-hidden="true"></i>Print label</button>
        </x-shared.cards.panel>
    </div>
</div>
