<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LoyaltySettingsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'spend_amount' => ['required', 'decimal:0,2', 'min:1', 'max:9999999'],
            'points_awarded' => ['required', 'integer', 'between:0,100000'],
            'tiers' => ['required', 'array'],
            'tiers.*.name' => ['required', 'string', 'max:80', 'distinct'],
            'tiers.*.minimum_points' => ['required', 'integer', 'between:0,100000000', 'distinct'],
            'tiers.*.points_multiplier' => ['required', 'decimal:0,2', 'between:0,100'],
            'tiers.*.benefits' => ['nullable', 'string', 'max:255'],
        ];
    }
}
