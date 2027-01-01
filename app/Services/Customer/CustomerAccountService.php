<?php

namespace App\Services\Customer;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CustomerAccountService
{
    public function __construct(private LoyaltyService $loyalty) {}

    /** @param array{first_name: string, last_name: string, email: string, mobile_number?: string|null, password: string} $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User($data);
            $user->roletype = Role::Customer;
            $user->save();
            $this->loyalty->enroll($user);

            return $user;
        });
    }

    /** @param array{first_name: string, last_name: string, mobile_number?: string|null, birth_date?: string|null, address?: string|null} $data */
    public function updateProfile(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->update(Arr::only($data, ['first_name', 'last_name', 'mobile_number']));
            $this->loyalty->enroll($user)->update(Arr::only($data, ['birth_date', 'address']));
        });
    }
}
