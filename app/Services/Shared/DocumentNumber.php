<?php

namespace App\Services\Shared;

use Illuminate\Support\Str;

/** Readable document numbers such as SALE-20270101-7KQ2ZD. The column's unique index is the final guard. */
class DocumentNumber
{
    public static function make(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
