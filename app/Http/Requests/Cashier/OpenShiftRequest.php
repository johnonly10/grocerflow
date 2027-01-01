<?php

namespace App\Http\Requests\Cashier;

use Illuminate\Foundation\Http\FormRequest;

class OpenShiftRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['opening_cash' => ['required', 'decimal:0,2', 'min:0', 'max:99999999']];
    }
}
