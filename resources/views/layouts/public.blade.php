@push('styles')
    @vite('resources/css/public/public.css')
@endpush
@php($pages = ['public.grocery' => 'Groceries', 'public.about' => 'About', 'public.contact' => 'Contact'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    @include('layouts.partials.head')
</head>
<body class="d-flex flex-column min-vh-100">
    <a href="#content" class="visually-hidden-focusable btn btn-primary position-absolute m-2 z-3">Skip to content</a>
    <nav class="navbar navbar-expand-md gf-topbar gf-site-nav" aria-label="Main">
        <div class="container">
            <a class="navbar-brand gf-brand me-4" href="{{ route('public.home') }}"><i class="bi bi-basket2-fill" aria-hidden="true"></i>{{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Toggle menu">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
            <div class="collapse navbar-collapse" id="main-menu">
                <ul class="navbar-nav me-auto gap-1 pt-2 pt-md-0">
                    @foreach ($pages as $route => $label)
                        <li class="nav-item">
                            <a @class(['nav-link', 'active' => request()->routeIs($route)]) href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
                <div class="d-flex gap-2 py-3 py-md-0">
                    @auth
                        <a class="btn btn-primary" href="{{ route(auth()->user()->roletype->dashboardRoute()) }}">My dashboard</a>
                    @else
                        <a class="btn btn-outline-secondary" href="{{ route('login') }}">Sign in</a>
                        <a class="btn btn-primary" href="{{ route('register') }}">Become a member</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
    <main id="content" class="flex-grow-1">
        @yield('content')
    </main>
    <footer class="gf-footer">
        <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3">
            <span class="text-secondary">&copy; {{ now()->year }} {{ config('app.name') }}</span>
            <ul class="list-unstyled d-flex flex-wrap gap-4 mb-0">
                @foreach ($pages as $route => $label)
                    <li><a href="{{ route($route) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
    </footer>
    <x-shared.flash />
</body>
</html>
