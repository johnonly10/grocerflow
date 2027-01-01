@extends('layouts.admin')
@section('title', 'Members')

@section('content')
    <x-shared.page-header title="Members" />
    <x-shared.search-form placeholder="Search by name, email or member number" />
    <x-shared.list :items="$members" icon="person-vcard" caption="Members" :headers="['Member', 'Number', 'Tier', 'Points' => 'text-end']" empty="No members found.">
        @foreach ($members as $member)
            <tr>
                <td><a href="{{ route('admin.members.show', $member) }}">{{ $member->user->name }}</a><br><small class="text-secondary text-break">{{ $member->user->email }}</small></td>
                <td class="text-nowrap">{{ $member->member_number }}</td>
                <td>{{ $member->membership?->tier?->name ?? 'None' }}</td>
                <td class="text-end gf-number">{{ Number::format($member->loyaltyAccount?->points_balance ?? 0) }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
