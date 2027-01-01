<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Validation\Rule;

trait ValidatesProductLines
{
    /** @return array<string, mixed> */
    protected function lineRules(bool $withCost = false): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'between:1,1000000'],
            ...($withCost ? ['items.*.unit_cost' => ['required', 'decimal:0,2', 'min:0', 'max:99999999']] : []),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['items.*.product_id' => 'product', 'items.*.quantity' => 'quantity', 'items.*.unit_cost' => 'unit cost'];
    }
}
