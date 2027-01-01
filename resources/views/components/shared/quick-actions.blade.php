{{-- Large links to the most common tasks. actions: [url, icon, label, permission or null] --}}
@props(['actions'])

@php($visible = array_filter($actions, fn ($action) => ! $action[3] || auth()->user()->can($action[3])))

@if ($visible)
    <nav {{ $attributes->merge(['class' => 'gf-actions mb-4']) }} aria-label="Common tasks">
        @foreach ($visible as [$url, $icon, $label])
            <a class="gf-action" href="{{ $url }}"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
        @endforeach
    </nav>
@endif
