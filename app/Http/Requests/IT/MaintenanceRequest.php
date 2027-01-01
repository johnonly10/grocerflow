<?php

namespace App\Http\Requests\IT;

use Illuminate\Foundation\Http\FormRequest;

class MaintenanceRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'maintenance_type' => ['required', 'string', 'max:80'],
            'component' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'scheduled_at' => ['required', 'date', 'after:2000-01-01', 'before:2100-01-01'],
        ];
    }
}
