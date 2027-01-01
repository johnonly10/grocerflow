<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both creating and updating a product. */
class ProductRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');

        $rules = [
            'name' => ['required', 'string', 'max:180'],
            'sku' => ['required', 'string', 'max:80', 'alpha_dash:ascii', Rule::unique('products')->ignore($product)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products')->ignore($product)],
            'category_id' => ['nullable', 'integer', Rule::exists('product_categories', 'id')],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit_of_measure' => ['required', 'string', 'max:30'],
            'track_expiration' => ['sometimes', 'boolean'],
            'is_basic_good' => ['sometimes', 'boolean'],
            'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
        ];

        // Changing an existing price needs its own permission; without it, submitted prices are ignored.
        if (! $product || $this->user()->hasPermission(Permission::ManagePrices)) {
            $rules['cost_price'] = ['required', 'decimal:0,2', 'min:0', 'max:99999999'];
            $rules['selling_price'] = ['required', 'decimal:0,2', 'min:0.01', 'max:99999999'];
        }

        return $rules;
    }
}
