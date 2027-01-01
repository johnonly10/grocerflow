@extends('layouts.admin')
@section('title', 'Stock incidents')

@section('content')
    <x-shared.page-header title="Stock incidents" description="Damage, expiry, theft and spills. Stock changes after approval.">
        @can('report-inventory-incident')
            <a class="btn btn-primary" href="{{ route('admin.incidents.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Report incident</a>
        @endcan
    </x-shared.page-header>
    <x-shared.list :items="$incidents" icon="exclamation-triangle" caption="Stock incidents" :headers="['Incident', 'Type', 'Reported by', 'Loss' => 'text-end', 'Status']" empty="No incidents reported.">
        @foreach ($incidents as $incident)
            <tr>
                <td><a href="{{ route('admin.incidents.show', $incident) }}">{{ $incident->incident_number }}</a><br><small class="text-secondary">{{ $incident->occurred_at->format('M j, Y') }}</small></td>
                <td>{{ ucfirst($incident->incident_type) }}</td>
                <td>{{ $incident->reporter->name }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $incident->estimated_loss) }}</td>
                <td><x-shared.badges.status :status="$incident->status" /></td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
