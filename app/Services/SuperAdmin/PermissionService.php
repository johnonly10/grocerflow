<?php

namespace App\Services\SuperAdmin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Shared\RolePermission;
use App\Services\Shared\AuditLogger;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    public function __construct(private AuditLogger $audit) {}

    /** @return array<string, list<string>> Granted permissions keyed by role value. */
    public function granted(): array
    {
        return RolePermission::orderBy('permission')->get()->groupBy('role')->map(fn ($rows) => $rows->pluck('permission')->all())->all();
    }

    /** @param array<string, list<string>> $submitted Permissions keyed by role value; a missing role loses all of its permissions. */
    public function sync(array $submitted): void
    {
        DB::transaction(function () use ($submitted) {
            $old = $this->granted();
            RolePermission::query()->delete();

            foreach (Role::cases() as $role) {
                foreach (Permission::assignableFor($role) as $permission) {
                    if (in_array($permission->value, $submitted[$role->value] ?? [], true)) {
                        RolePermission::create(['role' => $role->value, 'permission' => $permission->value]);
                    }
                }
            }

            $this->audit->record('permissions.updated', 'permissions', null, $old, $this->granted());
        });
    }
}
