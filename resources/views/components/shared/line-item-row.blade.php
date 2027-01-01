<div class="row g-2 mb-2 align-items-end" data-line>
    <div class="col-12 col-md">
        <label class="form-label small" for="item-{{ $index }}-product">Product</label>
        <select class="form-select" id="item-{{ $index }}-product" name="items[{{ $index }}][product_id]" required>
            <option value="">Choose a product</option>
            @foreach ($products as $id => $label)
                <option value="{{ $id }}" @selected((string) ($row['product_id'] ?? '') === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-5 col-md-2">
        <label class="form-label small" for="item-{{ $index }}-quantity">Quantity</label>
        <input class="form-control" id="item-{{ $index }}-quantity" name="items[{{ $index }}][quantity]" type="number" min="1" step="1" value="{{ $row['quantity'] ?? '' }}" required>
    </div>
    @if ($withCost)
        <div class="col-5 col-md-2">
            <label class="form-label small" for="item-{{ $index }}-cost">Unit cost (₱)</label>
            <input class="form-control" id="item-{{ $index }}-cost" name="items[{{ $index }}][unit_cost]" type="number" min="0" step="0.01" value="{{ $row['unit_cost'] ?? '' }}" required>
        </div>
    @endif
    <div class="col-auto"><button type="button" class="btn btn-link text-danger px-2" data-line-remove aria-label="Remove this product"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
</div>
