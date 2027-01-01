@props(['message', 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'gf-empty']) }}>
    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    <p class="mb-0">{{ $message }}</p>
    {{ $slot }}
</div>
