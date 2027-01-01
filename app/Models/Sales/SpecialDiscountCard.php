<?php

namespace App\Models\Sales;

use App\Enums\SpecialDiscountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A senior citizen or PWD ID that was used at this store. */
#[Fillable(['discount_type', 'id_number'])]
class SpecialDiscountCard extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['discount_type' => SpecialDiscountType::class];
    }

    /** The same ID typed with other spacing or dashes must count against the same weekly limit. */
    public static function normalize(string $idNumber): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $idNumber));
    }
}
