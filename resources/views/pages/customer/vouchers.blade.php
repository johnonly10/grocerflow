@extends('layouts.customer')
@section('title', 'Vouchers')

@push('scripts')
    @vite('resources/js/shared/barcode.js')
@endpush

@section('content')
    <x-shared.page-header title="Vouchers" :description="'You have '.Number::format($pointsBalance).' points.'" />
    @if ($claims->isNotEmpty())
        <h2 class="mb-3">Your vouchers</h2>
        <div class="row g-3 mb-4">
            @foreach ($claims as $claim)
                <div class="col-md-6 col-xl-4">
                    <x-shared.cards.panel class="h-100">
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <h3 class="h6 mb-0">{{ $claim->voucher->name }}, {{ $claim->voucher->discountLabel() }}</h3>
                            <x-shared.badges.status :status="$claim->status === 'claimed' && ! $claim->isUsable() ? 'expired' : ($claim->status === 'claimed' ? 'ready_to_use' : $claim->status)" />
                        </div>
                        @if ($claim->isUsable())
                            <div class="gf-barcode border">
                                <svg data-barcode="{{ $claim->code() }}" role="img" aria-label="Voucher barcode"></svg>
                                <div class="gf-number">{{ $claim->code() }}</div>
                            </div>
                        @endif
                        <p class="small text-secondary mb-0 mt-2">{{ $claim->expires_at ? 'Expires '.$claim->expires_at->format('M j, Y') : 'No expiry date' }}</p>
                    </x-shared.cards.panel>
                </div>
            @endforeach
        </div>
    @endif
    <h2 class="mb-3">Vouchers you can get</h2>
    <div class="row g-3 mb-4">
        @forelse ($vouchers as $voucher)
            <div class="col-md-6 col-xl-4">
                <x-shared.cards.panel class="h-100">
                    <h3 class="h6">{{ $voucher->name }}</h3>
                    <p class="fs-4 fw-semibold mb-1">{{ $voucher->discountLabel() }}</p>
                    <p>{{ $voucher->description }}</p>
                    <p class="small text-secondary">{{ $voucher->minimum_spend > 0 ? 'On purchases of at least '.Number::currency((float) $voucher->minimum_spend).'. ' : '' }}{{ $voucher->expires_at ? 'Until '.$voucher->expires_at->format('M j, Y').'. ' : '' }}Not valid on wholesale prices.</p>
                    @can('claim-vouchers')
                        <form method="POST" action="{{ route('customer.vouchers.claim', $voucher) }}" @if ($voucher->points_required) data-confirm="Use {{ Number::format($voucher->points_required) }} points for this voucher?" data-confirm-button="Claim voucher" @endif>
                            @csrf
                            <button class="btn btn-primary" @disabled($pointsBalance < $voucher->points_required)>{{ $voucher->points_required ? 'Claim for '.Number::format($voucher->points_required).' points' : 'Claim for free' }}</button>
                        </form>
                        @if ($pointsBalance < $voucher->points_required)
                            <p class="small text-secondary mb-0 mt-2">You need {{ Number::format($voucher->points_required - $pointsBalance) }} more points.</p>
                        @endif
                    @endcan
                </x-shared.cards.panel>
            </div>
        @empty
            <x-shared.empty-state icon="ticket-perforated" message="No vouchers are available right now." />
        @endforelse
    </div>
    {{ $vouchers->links() }}
@endsection
