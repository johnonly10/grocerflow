<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesProductLines;
use App\Models\Inventory\InventoryIncident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IncidentRequest extends FormRequest
{
    use ValidatesProductLines;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'incident_type' => ['required', Rule::in(InventoryIncident::TYPES)],
            'location' => ['nullable', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:3000'],
            'occurred_at' => ['required', 'date', 'before_or_equal:now', 'after:2000-01-01'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ...$this->lineRules(),
        ];
    }
}
