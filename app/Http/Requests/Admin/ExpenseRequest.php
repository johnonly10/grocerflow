<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'decimal:0,2', 'min:0.01', 'max:99999999'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:2000-01-01'],
        ];
    }
}
