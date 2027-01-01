@extends('layouts.auth')
@section('title', 'Confirm it is you')

@section('content')
    <p class="text-secondary">This action is sensitive. Enter your password, then repeat the action if it does not open by itself.</p>
    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf
        <x-shared.forms.input name="password" label="Password" type="password" autocomplete="current-password" required autofocus />
        <button class="btn btn-primary w-100">Confirm</button>
    </form>
@endsection
