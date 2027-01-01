<?php

namespace App\Enums;

enum SpecialDiscountType: string
{
    case Senior = 'senior';
    case Pwd = 'pwd';

    public function label(): string
    {
        return match ($this) {
            self::Senior => 'Senior citizen',
            self::Pwd => 'Person with disability',
        };
    }
}
