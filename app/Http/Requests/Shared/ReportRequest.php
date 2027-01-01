<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before:2100-01-01'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ($this->from()->gt($this->to()) || $this->from()->diffInDays($this->to()) > 366)) {
                $validator->errors()->add('to', 'Choose an end date within one year after the start date.');
            }
        }];
    }

    public function from(): Carbon
    {
        return $this->filled('from') ? Carbon::parse($this->input('from')) : today()->subDays(29);
    }

    public function to(): Carbon
    {
        return $this->filled('to') ? Carbon::parse($this->input('to')) : today();
    }
}
