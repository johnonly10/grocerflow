<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:40'],
            'store_tax_number' => ['nullable', 'string', 'max:80'],
            'tax_rate' => ['required', 'decimal:0,2', 'between:0,100'],
            'special_discount_rate' => ['sometimes', 'required', 'decimal:0,2', 'between:0,100'],
            'special_discount_weekly_limit' => ['sometimes', 'required', 'decimal:0,2', 'between:0,99999'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }
}
