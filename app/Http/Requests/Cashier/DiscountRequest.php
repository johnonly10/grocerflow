<?php

namespace App\Http\Requests\Cashier;

use App\Enums\SpecialDiscountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A cart with the discounts asked for. The checkout adds the payment. */
class DiscountRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'between:1,10000'],
            'voucher_code' => ['nullable', 'string', 'max:40', Rule::prohibitedIf(! $this->user()->can('redeem-vouchers'))],
            'special_discount' => ['nullable', 'array:type,id_number,holder_name,used_elsewhere'],
            'special_discount.type' => ['required_with:special_discount', Rule::enum(SpecialDiscountType::class)],
            'special_discount.id_number' => ['required_with:special_discount', 'string', 'max:50', 'regex:/[A-Za-z0-9]/'],
            'special_discount.holder_name' => ['required_with:special_discount', 'string', 'max:150'],
            'special_discount.used_elsewhere' => ['nullable', 'decimal:0,2', 'min:0', 'max:99999'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['special_discount.id_number' => 'ID number', 'special_discount.holder_name' => 'name on the ID', 'special_discount.used_elsewhere' => 'discount used at other stores'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'special_discount.id_number.required_with' => 'Enter the ID number.',
            'special_discount.holder_name.required_with' => 'Enter the name on the ID.',
        ];
    }
}
