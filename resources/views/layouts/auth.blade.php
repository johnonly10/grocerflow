<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    @include('layouts.partials.head')
</head>
<body class="bg-white">
    <div class="gf-auth">
        <main class="gf-auth-form">
            <a class="gf-brand mb-5 align-self-start" href="{{ route('public.home') }}"><i class="bi bi-basket2-fill" aria-hidden="true"></i>{{ config('app.name') }}</a>
            <h1 class="mb-3">@yield('title')</h1>
            @yield('content')
        </main>
        <aside class="gf-auth-about" aria-label="What you can do here">
            <p class="mb-4">See today's prices and what is in stock at the store.</p>
            <ul class="list-unstyled mb-0">
                <li><i class="bi bi-basket2" aria-hidden="true"></i>Check the shelf before you leave home</li>
                <li><i class="bi bi-person-vcard" aria-hidden="true"></i>Show your member card at the counter to earn points</li>
                <li><i class="bi bi-ticket-perforated" aria-hidden="true"></i>Use points for vouchers</li>
            </ul>
        </aside>
    </div>
    <x-shared.flash />
</body>
</html>
