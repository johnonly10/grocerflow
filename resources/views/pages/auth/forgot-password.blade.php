@extends('layouts.auth')
@section('title', 'Reset your password')

@section('content')
    <p class="text-secondary">Enter your email and we will send you a reset link.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-shared.forms.input name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <button class="btn btn-primary w-100">Send reset link</button>
    </form>
    <p class="mb-0 mt-3"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
