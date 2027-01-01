{{-- One figure. Place one or more in <div class="card gf-stats">. --}}
@props(['label', 'value', 'icon' => null, 'note' => null])

<div {{ $attributes->merge(['class' => 'gf-stat']) }}>
    <div class="gf-stat-label">@if ($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $label }}</div>
    <div class="gf-stat-value gf-number">{{ $value }}</div>
    @if ($note)
        <div class="small text-secondary">{{ $note }}</div>
    @endif
</div>
