<?php

namespace App\Services\Shared;

class Money
{
    /** amount x numerator / denominator, rounded to centavos. For amounts of zero or more. */
    public static function share(string $amount, string|int $numerator, string|int $denominator): string
    {
        return bcadd(bcdiv(bcmul($amount, (string) $numerator, 8), (string) $denominator, 8), '0.005', 2);
    }
}
