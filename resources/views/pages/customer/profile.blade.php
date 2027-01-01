@extends('layouts.customer')
@section('title', 'Profile')

@section('content')
    <x-shared.page-header title="Profile" />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" action="{{ route('customer.profile.update') }}">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-sm-6"><x-shared.forms.input name="first_name" label="First name" :value="$user->first_name" autocomplete="given-name" maxlength="100" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="last_name" label="Last name" :value="$user->last_name" autocomplete="family-name" maxlength="100" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="mobile_number" label="Mobile number" type="tel" :value="$user->mobile_number" autocomplete="tel" maxlength="20" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="birth_date" label="Birth date" type="date" :value="$user->customerProfile?->birth_date?->toDateString()" autocomplete="bday" /></div>
            </div>
            <x-shared.forms.textarea name="address" label="Address" :value="$user->customerProfile?->address" rows="2" maxlength="500" autocomplete="street-address" />
            <p class="small text-secondary">Your email is {{ $user->email }}. Contact support to change it.</p>
            <button class="btn btn-primary">Save profile</button>
        </form>
    </x-shared.cards.panel>
@endsection
