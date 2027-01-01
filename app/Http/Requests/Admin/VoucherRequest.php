<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:60', 'alpha_dash:ascii', Rule::unique('vouchers')->ignore($this->route('voucher'))],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'discount_type' => ['required', Rule::in(['fixed', 'percent'])],
            'discount_value' => ['required', 'decimal:0,2', 'min:0.01', $this->input('discount_type') === 'percent' ? 'max:100' : 'max:999999'],
            'minimum_spend' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'points_required' => ['required', 'integer', 'between:0,10000000'],
            'total_quantity' => ['nullable', 'integer', 'between:1,10000000'],
            'per_customer_limit' => ['nullable', 'integer', 'between:1,1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', Rule::in(['draft', 'active', 'inactive'])],
        ];
    }
}
