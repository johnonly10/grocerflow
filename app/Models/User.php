<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Loyalty\CustomerProfile;
use App\Models\Shared\EmployeeProfile;
use App\Models\Shared\RolePermission;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** roletype and is_active are left out of Fillable so a request can never set them in bulk. */
#[Fillable(['first_name', 'last_name', 'email', 'mobile_number', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'roletype' => Role::class,
            'password' => 'hashed',
        ];
    }

    /** @return Attribute<string, never> */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->first_name} {$this->last_name}"));
    }

    /** @return HasOne<CustomerProfile, $this> */
    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    /** @return HasOne<EmployeeProfile, $this> */
    public function employeeProfile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->roletype === Role::SuperAdmin;
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission->value, $this->grantedPermissions(), true);
    }

    /** @return list<string> */
    private function grantedPermissions(): array
    {
        return once(fn () => RolePermission::where('role', $this->roletype)->pluck('permission')->all());
    }
}
