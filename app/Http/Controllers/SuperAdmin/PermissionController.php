<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\PermissionRequest;
use App\Services\SuperAdmin\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function __construct(private PermissionService $permissions) {}

    public function edit(): View
    {
        return view('pages.super-admin.permissions', [
            'roles' => collect(Role::cases())->filter(fn (Role $role) => Permission::assignableFor($role) !== []),
            'granted' => $this->permissions->granted(),
        ]);
    }

    public function update(PermissionRequest $request): RedirectResponse
    {
        $this->permissions->sync($request->validated('permissions') ?? []);

        return redirect()->route('super-admin.permissions.edit')->with('success', 'Permissions saved.');
    }
}
