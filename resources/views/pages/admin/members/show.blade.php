@extends('layouts.admin')
@section('title', $member->user->name)

@section('content')
    <x-shared.page-header :title="$member->user->name" :description="$member->member_number.', '.($member->membership?->tier?->name ?? 'no tier')" />
    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card gf-stats mb-3"><x-shared.cards.stat icon="stars" label="Points" :value="Number::format($member->loyaltyAccount->points_balance)" :note="Number::format($member->loyaltyAccount->lifetime_points_earned).' earned in total'" /></div>
            @can('adjust-loyalty-points')
                <x-shared.cards.panel title="Adjust points">
                    <form method="POST" action="{{ route('admin.members.adjust', $member) }}" data-confirm="Change this member's points?" data-confirm-button="Adjust points">
                        @csrf
                        <x-shared.forms.input name="points" label="Points to add" type="number" step="1" hint="Use a minus sign to take points away." required />
                        <x-shared.forms.input name="reason" label="Reason" maxlength="255" hint="The member sees this." required />
                        <button class="btn btn-primary">Adjust points</button>
                    </form>
                </x-shared.cards.panel>
            @endcan
        </div>
        <div class="col">
            <x-shared.list title="Points history" :items="$transactions" icon="stars" caption="Points history" :headers="['Date', 'Details', 'Points' => 'text-end', 'Balance' => 'text-end']" empty="No points yet.">
                @foreach ($transactions as $transaction)
                    <tr>
                        <td class="text-nowrap">{{ $transaction->occurred_at->format('M j, Y') }}</td>
                        <td>{{ $transaction->description }}</td>
                        <td class="text-end gf-number">{{ sprintf('%+d', $transaction->points_change) }}</td>
                        <td class="text-end gf-number">{{ $transaction->balance_after }}</td>
                    </tr>
                @endforeach
            </x-shared.list>
        </div>
    </div>
@endsection
