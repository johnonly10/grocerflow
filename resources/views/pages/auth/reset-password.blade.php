@extends('layouts.auth')
@section('title', 'Choose a new password')

@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-shared.forms.input name="email" label="Email" type="email" :value="$email" autocomplete="username" required />
        <x-shared.forms.input name="password" label="New password" type="password" autocomplete="new-password" hint="At least 8 characters, with letters and numbers." required autofocus />
        <x-shared.forms.input name="password_confirmation" label="Repeat new password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100">Save password</button>
    </form>
@endsection
