<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Used for banners and promotions. */
class WebsiteContentRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isBanner = $this->route('type') === 'banners';
        $isNew = $this->route('id') === null;

        return [
            'title' => ['required', 'string', 'max:160'],
            'image' => [$isBanner && $isNew ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['required', 'boolean'],
            // Only web addresses, so a link can never run a script.
            ...($isBanner ? ['link_url' => ['nullable', 'url:http,https', 'max:255']] : ['description' => ['nullable', 'string', 'max:2000']]),
        ];
    }
}
