{{-- Shared signed-in layout. Each role layout passes its area name and navigation: [route, icon, label, permission or null]. A plain string is a heading. --}}
@php
    $visibleItems = array_values(array_filter($navigation, fn ($item) => is_string($item) || ! $item[3] || auth()->user()->can($item[3]->value)));
    $links = array_values(array_filter($visibleItems, 'is_array'));
    // Few pages fit in a bar at the bottom of a phone, so nobody has to open a menu.
    $hasTabs = count($links) === count($visibleItems) && count($links) <= 5;
    $isActive = fn (string $route) => request()->routeIs($route, Str::beforeLast($route, '.index').'.*');
    $areas = auth()->user()->isSuperAdmin() ? ['super-admin' => 'System', 'admin' => 'Store', 'it' => 'IT'] : [];
    $unreadCount = auth()->user()->unreadNotifications()->count();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    @include('layouts.partials.head')
</head>
<body @class(['gf-has-tabs' => $hasTabs])>
    <a href="#content" class="visually-hidden-focusable btn btn-primary position-absolute m-2 z-3">Skip to content</a>
    <div class="gf-shell">
        <div class="offcanvas-lg offcanvas-start gf-sidebar" tabindex="-1" id="sidebar" aria-label="{{ $area }} menu">
            <div class="gf-sidebar-head">
                <a class="gf-brand" href="{{ route(auth()->user()->roletype->dashboardRoute()) }}"><i class="bi bi-basket2-fill" aria-hidden="true"></i>{{ config('app.name') }}</a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"></button>
            </div>
            @if ($areas)
                <nav class="gf-areas" aria-label="Areas">
                    @foreach ($areas as $prefix => $label)
                        <a href="{{ route("{$prefix}.dashboard") }}" @if (request()->routeIs("{$prefix}.*")) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
            <nav class="gf-nav w-100" aria-label="{{ $area }}">
                <ul class="nav flex-column gap-1">
                    @foreach ($visibleItems as $position => $item)
                        @if (is_string($item))
                            @if (is_array($visibleItems[$position + 1] ?? null))
                                <li class="gf-nav-heading">{{ $item }}</li>
                            @endif
                        @else
                            @php([$route, $icon, $label] = $item)
                            <li class="nav-item">
                                <a href="{{ route($route) }}" @class(['nav-link', 'active' => $isActive($route)]) @if ($isActive($route)) aria-current="page" @endif>
                                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </nav>
        </div>
        <div>
            <div class="gf-topbar d-flex align-items-center gap-2 px-3 px-lg-4">
                <button @class(['btn gf-icon-button d-lg-none', 'd-none' => $hasTabs]) type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open menu">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>
                <a class="gf-brand d-lg-none" href="{{ route(auth()->user()->roletype->dashboardRoute()) }}"><i class="bi bi-basket2-fill" aria-hidden="true"></i>{{ config('app.name') }}</a>
                <div class="gf-location d-none d-lg-block">{{ $area }} <span class="mx-1" aria-hidden="true">/</span> <strong>@yield('title')</strong></div>
                <a class="btn gf-icon-button ms-auto" href="{{ route('notifications.index') }}" aria-label="Notifications, {{ $unreadCount }} unread">
                    <i class="bi bi-bell" aria-hidden="true"></i>
                    @if ($unreadCount)
                        <span class="badge rounded-pill gf-bell-count" aria-hidden="true">{{ min($unreadCount, 99) }}</span>
                    @endif
                </a>
                <div class="dropdown">
                    <button class="btn border-0 text-body dropdown-toggle px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Your account, {{ auth()->user()->name }}">
                        <span class="gf-avatar" aria-hidden="true">{{ Str::upper(Str::substr(auth()->user()->first_name, 0, 1).Str::substr(auth()->user()->last_name, 0, 1)) }}</span>
                        <span class="d-none d-md-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text fw-medium">{{ auth()->user()->name }}<span class="d-block small fw-normal text-secondary">{{ auth()->user()->roletype->label() }}</span></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('public.home') }}"><i class="bi bi-shop text-secondary" aria-hidden="true"></i>Store website</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item"><i class="bi bi-box-arrow-right text-secondary" aria-hidden="true"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
            <main id="content" class="gf-main">
                @yield('content')
            </main>
        </div>
    </div>
    @if ($hasTabs)
        <nav class="gf-tabs gf-no-print" aria-label="{{ $area }} pages">
            @foreach ($links as [$route, $icon, $label])
                <a href="{{ route($route) }}" @if ($isActive($route)) aria-current="page" @endif><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
    <x-shared.flash />
    @stack('scripts')
</body>
</html>
