@extends('layouts.customer')
@section('title', 'My card')

@push('scripts')
    @vite('resources/js/shared/barcode.js')
@endpush

@section('content')
    <x-shared.page-header title="My card" description="Show this to the cashier before you pay to earn points." />
    <div class="row g-4">
        <div class="col-lg-5">
            <x-customer.member-card :$profile />
            <p class="small text-secondary mt-2">Member since {{ $profile->membership->joined_at->format('F j, Y') }}. {{ $profile->membership->tier?->benefits }}</p>
        </div>
        <div class="col-lg-7">
            <x-shared.cards.panel title="Points history" flush>
                @if ($transactions->isEmpty())
                    <x-shared.empty-state icon="stars" message="Points appear here after your first purchase." />
                @else
                    <x-shared.table caption="Points history" :headers="['Date', 'Details', 'Points' => 'text-end', 'Balance' => 'text-end']">
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td class="text-nowrap">{{ $transaction->occurred_at->format('M j, Y') }}</td>
                                <td>{{ $transaction->description }}</td>
                                <td class="text-end gf-number">{{ sprintf('%+d', $transaction->points_change) }}</td>
                                <td class="text-end gf-number">{{ $transaction->balance_after }}</td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>
    </div>
@endsection
