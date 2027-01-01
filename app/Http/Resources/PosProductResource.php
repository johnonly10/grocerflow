<?php

namespace App\Http\Resources;

use App\Models\Product\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class PosProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'barcode' => $this->barcode,
            'unit' => $this->unit_of_measure,
            'price' => $this->selling_price,
            'wholesale_price' => $this->hasWholesalePrice() ? $this->wholesale_price : null,
            'wholesale_min_quantity' => $this->wholesale_min_quantity,
            'is_basic_good' => $this->is_basic_good,
            'available' => $this->availableQuantity(),
        ];
    }
}
