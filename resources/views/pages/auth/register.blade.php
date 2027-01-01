@extends('layouts.auth')
@section('title', 'Become a member')

@section('content')
    <form method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="row">
            <div class="col-sm-6"><x-shared.forms.input name="first_name" label="First name" autocomplete="given-name" maxlength="100" required autofocus /></div>
            <div class="col-sm-6"><x-shared.forms.input name="last_name" label="Last name" autocomplete="family-name" maxlength="100" required /></div>
        </div>
        <x-shared.forms.input name="email" label="Email" type="email" autocomplete="username" required />
        <x-shared.forms.input name="mobile_number" label="Mobile number (optional)" type="tel" autocomplete="tel" maxlength="20" />
        <x-shared.forms.input name="password" label="Password" type="password" autocomplete="new-password" hint="At least 8 characters, with letters and numbers." required />
        <x-shared.forms.input name="password_confirmation" label="Repeat password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100">Create account</button>
    </form>
    <p class="mb-0 mt-3">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
