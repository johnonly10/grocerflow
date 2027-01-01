<?php

namespace App\Http\Requests\Cashier;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class CheckoutRequest extends DiscountRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'request_key' => ['required', 'uuid'],
            'expected_total' => ['required', 'decimal:0,2', 'min:0'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'amount_tendered' => ['nullable', 'required_if:payment_method,cash', 'decimal:0,2', 'min:0', 'max:99999999'],
            'provider_reference' => ['nullable', 'required_unless:payment_method,cash', 'string', 'max:120'],
            'member_number' => ['nullable', 'string', Rule::exists('customer_profiles', 'member_number')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'member_number.exists' => 'No member has this number.',
            'amount_tendered.required_if' => 'Enter the cash received.',
            'provider_reference.required_unless' => 'Enter the payment reference number.',
        ];
    }
}
