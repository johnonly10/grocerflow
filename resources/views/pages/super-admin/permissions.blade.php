@extends('layouts.super-admin')
@section('title', 'Permissions')

@section('content')
    <x-shared.page-header title="Permissions" description="What each role may do. Super Admin can always do everything." />
    <form method="POST" action="{{ route('super-admin.permissions.update') }}" data-confirm="Save these permissions? They apply immediately." data-confirm-button="Save">
        @csrf
        @method('PUT')
        <p>Permissions marked <span class="badge text-warning-emphasis bg-warning-subtle">Sensitive</span> let someone approve requests, change prices, give away value or see profit. They start switched off.</p>
        @foreach ($roles as $role)
            <x-shared.cards.panel :title="$role->label()" class="mb-3">
                <div class="gf-columns">
                    @foreach (collect(App\Enums\Permission::assignableFor($role))->groupBy(fn ($permission) => $permission->group()) as $group => $permissions)
                        <fieldset class="mb-4">
                            @if ($group !== 'General')
                                <legend class="h6 mb-2">{{ $group }}</legend>
                            @endif
                            @foreach ($permissions as $permission)
                                <div class="form-check py-1">
                                    <input class="form-check-input" type="checkbox" id="{{ $permission->value }}" name="permissions[{{ $role->value }}][]" value="{{ $permission->value }}" @checked(in_array($permission->value, $granted[$role->value] ?? [], true))>
                                    <label class="form-check-label" for="{{ $permission->value }}">{{ $permission->label() }} @unless ($permission->isGrantedByDefault())<span class="badge text-warning-emphasis bg-warning-subtle">Sensitive</span>@endunless</label>
                                </div>
                            @endforeach
                        </fieldset>
                    @endforeach
                </div>
            </x-shared.cards.panel>
        @endforeach
        <button class="btn btn-primary">Save permissions</button>
    </form>
@endsection
