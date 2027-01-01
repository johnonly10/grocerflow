@extends('layouts.admin')
@section('title', $product->exists ? 'Edit product' : 'Add product')

@php($canSetPrice = ! $product->exists || auth()->user()->can('manage-prices'))

@section('content')
    <x-shared.page-header :title="$product->exists ? 'Edit '.$product->name : 'Add product'" />
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
        @csrf
        @if ($product->exists)
            @method('PUT')
        @endif
        <div class="row g-3">
            <div class="col-lg-7">
                <x-shared.cards.panel title="Details">
                    <x-shared.forms.input name="name" label="Name" :value="$product->name" maxlength="180" required />
                    <div class="row">
                        <div class="col-sm-6"><x-shared.forms.input name="sku" label="SKU" :value="$product->sku" maxlength="80" required /></div>
                        <div class="col-sm-6"><x-shared.forms.input name="barcode" label="Barcode" :value="$product->barcode" maxlength="100" hint="Click here and scan, or type it." /></div>
                        <div class="col-sm-6"><x-shared.forms.select name="category_id" label="Category" :options="$categories" :value="$product->category_id" placeholder="None" /></div>
                        <div class="col-sm-6"><x-shared.forms.select name="brand_id" label="Brand" :options="$brands" :value="$product->brand_id" placeholder="None" /></div>
                    </div>
                    <x-shared.forms.textarea name="description" label="Description" :value="$product->description" maxlength="5000" />
                </x-shared.cards.panel>
            </div>
            <div class="col-lg-5">
                <x-shared.cards.panel title="Price and stock">
                    <div class="row">
                        <div class="col-6"><x-shared.forms.input name="cost_price" label="Cost (₱)" type="number" step="0.01" min="0" :value="$product->cost_price" :disabled="! $canSetPrice" required /></div>
                        <div class="col-6"><x-shared.forms.input name="selling_price" label="Selling price (₱)" type="number" step="0.01" min="0.01" :value="$product->selling_price" :disabled="! $canSetPrice" required /></div>
                        @unless ($canSetPrice)
                            <p class="form-text mt-0">A Super Admin must allow you to change prices.</p>
                        @endunless
                        <div class="col-6"><x-shared.forms.input name="unit_of_measure" label="Unit" :value="$product->unit_of_measure" maxlength="30" required /></div>
                        <div class="col-6"><x-shared.forms.input name="minimum_stock" label="Minimum stock" type="number" min="0" :value="$product->minimum_stock" required /></div>
                    </div>
                    <x-shared.forms.switch name="is_basic_good" label="Basic good, senior citizen and PWD discount applies" :checked="$product->is_basic_good" />
                    <x-shared.forms.switch name="track_expiration" label="Ask for an expiry date on delivery" :checked="$product->track_expiration" />
                    <x-shared.forms.switch name="is_active" label="For sale" :checked="$product->is_active" />
                    <x-shared.forms.switch name="is_featured" label="Feature on the home page" :checked="$product->is_featured" />
                </x-shared.cards.panel>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button class="btn btn-primary">Save product</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.products.index') }}">Cancel</a>
        </div>
    </form>
    @if ($product->exists)
        @include('pages.admin.products.partials.images')
    @endif
@endsection
