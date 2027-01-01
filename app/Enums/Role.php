<?php

namespace App\Enums;

/** The five primary roles. Values match the users.roletype column. */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case It = 'IT';
    case Cashier = 'cashier';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::It => 'IT',
            self::Cashier => 'Cashier',
            self::Customer => 'Customer',
        };
    }

    /** Route prefix, layout name and view folder of the role's area. */
    public function area(): string
    {
        return match ($this) {
            self::SuperAdmin => 'super-admin',
            self::Admin => 'admin',
            self::It => 'it',
            self::Cashier => 'cashier',
            self::Customer => 'customer',
        };
    }

    public function dashboardRoute(): string
    {
        return $this->area().'.dashboard';
    }

    public function layout(): string
    {
        return 'layouts.'.$this->area();
    }
}
