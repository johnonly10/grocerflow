<?php

namespace App\Services\SuperAdmin;

use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Services\Customer\LoyaltyService;
use App\Services\Shared\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserManagementService
{
    private const AUDITED = ['first_name', 'last_name', 'email', 'mobile_number', 'roletype', 'is_active'];

    private const EMPLOYMENT = ['employee_number', 'job_title', 'hire_date'];

    public function __construct(private AuditLogger $audit, private LoyaltyService $loyalty) {}

    /** @param array<string, mixed> $data */
    public function save(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $role = Role::from($data['roletype']);
            $isActive = (bool) $data['is_active'];

            if ($user->is($actor) && ($role !== $user->roletype || ! $isActive)) {
                throw new BusinessRuleException('You cannot change your own role or deactivate your own account.');
            }

            $old = $user->exists ? $user->only(self::AUDITED) : null;

            if (blank($data['password'] ?? null)) {
                unset($data['password']);
            }

            $user->fill(Arr::except($data, ['roletype', 'is_active', ...self::EMPLOYMENT]));
            $user->roletype = $role;
            $user->is_active = $isActive;
            $user->save();

            if ($role === Role::Customer) {
                $this->loyalty->enroll($user);
            }

            if ($role !== Role::Customer && filled($data['employee_number'] ?? null)) {
                $user->employeeProfile()->updateOrCreate([], [...Arr::only($data, self::EMPLOYMENT), 'status' => $isActive]);
            }

            $this->audit->record($old ? 'user.updated' : 'user.created', 'users', $user, $old, [
                ...$user->only(self::AUDITED),
                'password_changed' => isset($data['password']),
            ]);

            return $user;
        });
    }
}
