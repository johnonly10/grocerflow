<?php

namespace App\Http\Requests\Admin;

use App\Models\Product\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StockCountRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
            'counts' => ['required', 'array', 'max:500'],
            'counts.*' => ['nullable', 'integer', 'between:0,1000000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $ids = array_keys(array_filter((array) $this->input('counts'), fn ($count) => $count !== null && $count !== ''));

            if ($ids === [] || Product::whereIn('id', $ids)->count() !== count($ids)) {
                $validator->errors()->add('counts', 'Enter the counted quantity of at least one product.');
            }
        }];
    }
}
