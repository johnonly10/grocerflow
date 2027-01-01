@extends('layouts.super-admin')
@section('title', 'Users')

@section('content')
    <x-shared.page-header title="Users">
        <a class="btn btn-primary" href="{{ route('super-admin.users.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add user</a>
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by name or email">
        <select name="role" class="form-select w-auto" aria-label="Role">
            <option value="">All roles</option>
            @foreach (App\Enums\Role::cases() as $role)
                <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
    </x-shared.search-form>
    <x-shared.cards.panel flush>
        @if ($users->isEmpty())
            <x-shared.empty-state icon="people" message="No users found." />
        @else
            <x-shared.table caption="Users" :headers="['Name', 'Role', 'Last sign-in', 'Status', 'Actions' => 'text-end']">
                @foreach ($users as $user)
                    <tr>
                        <td><div class="fw-medium">{{ $user->name }}</div><small class="text-secondary">{{ $user->email }}</small></td>
                        <td>{{ $user->roletype->label() }}</td>
                        <td class="text-nowrap">{{ $user->last_login_at?->format('M j, Y, g:i A') ?? 'Never' }}</td>
                        <td><x-shared.badges.status :status="$user->is_active ? 'active' : 'inactive'" /></td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('super-admin.users.edit', $user) }}" aria-label="Edit {{ $user->name }}">Edit</a></td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
    <div class="mt-3">{{ $users->links() }}</div>
@endsection
