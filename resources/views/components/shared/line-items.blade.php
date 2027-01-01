{{-- Product rows that can be added and removed. lines: list of product_id, quantity and unit_cost. --}}
@props(['products', 'lines' => [], 'withCost' => false])

@php($rows = old('items', $lines) ?: [[]])

<fieldset data-line-items data-next-index="{{ count($rows) ? max(array_keys($rows)) + 1 : 0 }}" class="mb-3">
    <legend class="form-label fs-6">Products</legend>
    <div data-line-rows>
        @foreach ($rows as $index => $row)
            @include('components.shared.line-item-row')
        @endforeach
    </div>
    <template>@include('components.shared.line-item-row', ['index' => '__INDEX__', 'row' => []])</template>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-line-add>Add product</button>
</fieldset>
