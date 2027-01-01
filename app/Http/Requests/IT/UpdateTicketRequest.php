<?php

namespace App\Http\Requests\IT;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Support\SupportTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('roletype', Role::It->value)->where('is_active', true)],
        ];
    }
}
