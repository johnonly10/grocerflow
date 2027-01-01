@extends('layouts.it')
@section('title', 'Home')

@php($failing = collect($checks)->where('status', 'failing')->count())

@section('content')
    <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" :description="'IT today, '.today()->format('l, F j').'.'" />
    @can('view-system-health')
        <div @class(['alert d-flex align-items-center gap-3 mb-3', $failing ? 'alert-danger' : 'alert-success'])>
            <i class="bi bi-{{ $failing ? 'exclamation-octagon-fill' : 'check-circle-fill' }} fs-3" aria-hidden="true"></i>
            <div>
                <strong class="d-block">{{ $failing ? $failing.' '.Str::plural('service', $failing).' not working' : 'Everything is working' }}</strong>
                Checked at {{ now()->format('g:i A') }}
            </div>
        </div>
    @endcan
    <x-shared.quick-actions :actions="[
        [route('it.support.index'), 'life-preserver', 'Answer tickets', 'manage-support-tickets'],
        [route('it.backups.index'), 'database-down', 'Back up the data', 'manage-backups'],
        [route('it.maintenance.index'), 'tools', 'Plan maintenance', 'manage-maintenance'],
        [route('it.security.index'), 'shield-exclamation', 'Check sign-ins', 'view-security-events'],
    ]" />
    <div class="row g-3">
        @can('view-system-health')
            <div class="col-lg-5 order-lg-2"><x-shared.cards.panel title="Services" flush class="h-100"><x-shared.health-checks :$checks /></x-shared.cards.panel></div>
        @endcan
        @can('manage-support-tickets')
            <div class="col-lg-7">
                <x-shared.cards.panel :title="'Open tickets ('.$openTicketCount.')'" flush class="h-100">
                    @if ($unassignedTicketCount)
                        <x-slot:actions><span class="badge text-warning-emphasis bg-warning-subtle">{{ $unassignedTicketCount }} without a person</span></x-slot:actions>
                    @endif
                    @if ($tickets->isEmpty())
                        <x-shared.empty-state icon="check2-circle" message="No open tickets." />
                    @else
                        <x-shared.table caption="Latest open tickets" :headers="['Ticket', 'From', 'Priority', 'Status']">
                            @foreach ($tickets as $ticket)
                                <tr>
                                    <td><a href="{{ route('support.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                                    <td>{{ $ticket->creator->name }}</td>
                                    <td><x-shared.badges.status :status="$ticket->priority" /></td>
                                    <td><x-shared.badges.status :status="$ticket->status->value" /></td>
                                </tr>
                            @endforeach
                        </x-shared.table>
                    @endif
                </x-shared.cards.panel>
            </div>
        @endcan
    </div>
@endsection
