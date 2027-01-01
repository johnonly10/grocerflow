<?php

namespace App\Services\Shared;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Shared\RolePermission;
use App\Models\User;
use App\Notifications\SystemAlert;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    /** Tell everyone who can act on something, except the person who caused it. */
    public function holders(Permission $permission, string $message, string $url, User $except): void
    {
        $roles = RolePermission::where('permission', $permission->value)->pluck('role')->push(Role::SuperAdmin->value);

        Notification::send(
            User::whereIn('roletype', $roles)->where('is_active', true)->whereKeyNot($except->id)->get(),
            new SystemAlert($message, $url),
        );
    }

    public function user(int $userId, string $message, string $url): void
    {
        User::find($userId)?->notify(new SystemAlert($message, $url));
    }
}
