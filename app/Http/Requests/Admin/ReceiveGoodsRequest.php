<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveGoodsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_delivery_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array'],
            'lines.*.accepted' => ['nullable', 'integer', 'between:0,1000000'],
            'lines.*.rejected' => ['nullable', 'integer', 'between:0,1000000'],
            'lines.*.rejection_reason' => ['nullable', 'string', 'max:255'],
            'lines.*.batch_number' => ['nullable', 'string', 'max:100'],
            'lines.*.expires_at' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['lines.*.expires_at' => 'expiry date', 'lines.*.accepted' => 'accepted quantity', 'lines.*.rejected' => 'rejected quantity'];
    }
}
