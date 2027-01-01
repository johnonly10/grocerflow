{{-- Needs resources/js/shared/barcode.js on the page. --}}
@props(['profile'])

<div {{ $attributes->merge(['class' => 'gf-member-card p-4']) }}>
    <div class="d-flex justify-content-between mb-3">
        <span class="fw-semibold"><i class="bi bi-basket2-fill me-2" aria-hidden="true"></i>{{ config('app.name') }}</span>
        <span>{{ $profile->membership->tier?->name ?? 'Member' }}</span>
    </div>
    <div class="fs-4 fw-semibold">{{ $profile->user->name }}</div>
    <div class="mb-3">{{ Number::format($profile->loyaltyAccount->points_balance) }} points</div>
    <div class="gf-barcode">
        <svg data-barcode="{{ $profile->member_number }}" role="img" aria-label="Member barcode"></svg>
        <div class="gf-number">{{ $profile->member_number }}</div>
    </div>
</div>
