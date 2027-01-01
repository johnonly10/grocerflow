{{-- A page below a list gets a link back to it, worked out from the route name: admin.products.edit goes back to admin.products.index. --}}
@props(['title', 'description' => null])

@php
    $current = request()->route()?->getName() ?? '';
    $parts = explode('.', $current);
    $back = null;

    while (! $back && array_pop($parts) && count($parts) > 0) {
        $name = implode('.', $parts).'.index';
        $name = $name === 'support.index' && auth()->user()?->can('manage-support-tickets') ? 'it.support.index' : $name;
        $route = $name === $current ? null : Route::getRoutes()->getByName($name);
        $back = $route && ! $route->parameterNames() ? $name : null;
    }

    $backLabel = $back ? ['transactions' => 'past sales', 'support' => 'tickets'][$segment = Str::afterLast(Str::beforeLast($back, '.'), '.')] ?? str_replace('-', ' ', $segment) : null;
@endphp

<header class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        @if ($back)
            <a class="gf-back gf-no-print" href="{{ route($back) }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>Back to {{ $backLabel }}</a>
        @endif
        <h1 class="mb-1">{{ $title }}</h1>
        @if ($description)
            <p class="text-secondary mb-0">{{ $description }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2 gf-no-print">{{ $slot }}</div>
    @endif
</header>
