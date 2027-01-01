@extends('layouts.super-admin')
@section('title', $user->exists ? 'Edit user' : 'Add user')

@section('content')
    <x-shared.page-header :title="$user->exists ? 'Edit '.$user->name : 'Add user'" />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" action="{{ $user->exists ? route('super-admin.users.update', $user) : route('super-admin.users.store') }}">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif
            <div class="row">
                <div class="col-sm-6"><x-shared.forms.input name="first_name" label="First name" :value="$user->first_name" maxlength="100" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="last_name" label="Last name" :value="$user->last_name" maxlength="100" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="email" label="Email" type="email" :value="$user->email" autocomplete="off" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="mobile_number" label="Mobile number" type="tel" :value="$user->mobile_number" maxlength="20" /></div>
                <div class="col-sm-6"><x-shared.forms.select name="roletype" label="Role" :options="collect(App\Enums\Role::cases())->mapWithKeys(fn ($role) => [$role->value => $role->label()])" :value="$user->roletype?->value" placeholder="Choose a role" required /></div>
                <div class="w-100"></div>
                <div class="col-sm-6"><x-shared.forms.input name="password" :label="$user->exists ? 'New password' : 'Password'" type="password" autocomplete="new-password" :hint="$user->exists ? 'Leave empty to keep the current password.' : 'At least 8 characters, with letters and numbers.'" :required="! $user->exists" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" :required="! $user->exists" /></div>
            </div>
            <h2 class="mt-2">Employment</h2>
            <p class="text-secondary">For staff only. Fill in all three, or none.</p>
            <div class="row">
                <div class="col-sm-4"><x-shared.forms.input name="employee_number" label="Employee number" :value="$user->employeeProfile?->employee_number" maxlength="50" /></div>
                <div class="col-sm-4"><x-shared.forms.input name="job_title" label="Job title" :value="$user->employeeProfile?->job_title" maxlength="120" /></div>
                <div class="col-sm-4"><x-shared.forms.input name="hire_date" label="Hired on" type="date" :value="$user->employeeProfile?->hire_date?->toDateString()" /></div>
            </div>
            <x-shared.forms.switch name="is_active" label="Can sign in" :checked="$user->is_active" />
            <button class="btn btn-primary">Save user</button>
            <a class="btn btn-outline-secondary" href="{{ route('super-admin.users.index') }}">Cancel</a>
        </form>
    </x-shared.cards.panel>
@endsection
