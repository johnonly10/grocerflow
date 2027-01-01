@extends('layouts.it')
@section('title', 'Security events')

@section('content')
    <x-shared.page-header title="Security events" description="Sign-ins, failed sign-ins and password changes." />
    <div class="row mb-3"><div class="col-sm-6 col-xl-3"><div class="card gf-stats"><x-shared.cards.stat icon="shield-exclamation" label="Failed sign-ins today" :value="$failedToday" /></div></div></div>
    <x-shared.list :items="$events" icon="shield-check" caption="Security events" :headers="['When', 'Event', 'Account', 'Address']" empty="No events recorded.">
        @foreach ($events as $event)
            <tr>
                <td class="text-nowrap">{{ $event->created_at->format('M j, g:i:s A') }}</td>
                <td>{{ ucfirst(str_replace(['.', '_'], ' ', Str::after($event->action, 'auth.'))) }}</td>
                <td class="text-break">{{ $event->user?->name ?? ($event->new_values['email'] ?? 'Unknown') }}</td>
                <td>{{ $event->ip_address }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
