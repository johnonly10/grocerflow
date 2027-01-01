<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UserRequest;
use App\Models\User;
use App\Services\SuperAdmin\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserManagementService $users) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', Rule::enum(Role::class)]]);

        return view('pages.super-admin.users.index', [
            'users' => User::query()
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereAny(['first_name', 'last_name', 'email'], 'like', "%{$search}%"))
                ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('roletype', $role))
                ->orderBy('last_name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        $user = new User;
        $user->is_active = true;

        return view('pages.super-admin.users.form', ['user' => $user]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->users->save(new User, $request->validated(), $request->user());

        return redirect()->route('super-admin.users.index')->with('success', "{$user->name}'s account was created.");
    }

    public function edit(User $user): View
    {
        return view('pages.super-admin.users.form', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->save($user, $request->validated(), $request->user());

        return redirect()->route('super-admin.users.index')->with('success', "{$user->name}'s account was updated.");
    }
}
