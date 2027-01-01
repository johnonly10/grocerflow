@extends('layouts.auth')
@section('title', 'Sign in')

@section('content')
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <x-shared.forms.input name="email" label="Email" type="email" autocomplete="username" required autofocus />
        <x-shared.forms.input name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="d-flex justify-content-between mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
                <label class="form-check-label" for="remember">Stay signed in</label>
            </div>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-100">Sign in</button>
    </form>
    <p class="mb-0 mt-3">New here? <a href="{{ route('register') }}">Become a member</a></p>
@endsection
