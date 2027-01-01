@extends('layouts.it')
@section('title', 'Monitoring')

@section('content')
    <x-shared.page-header title="Monitoring" :description="'Checked live at '.now()->format('g:i:s A')">
        <a class="btn btn-outline-primary" href="{{ route('it.monitoring.index') }}">Check again</a>
    </x-shared.page-header>
    <div class="row g-3">
        <div class="col-lg-7"><x-shared.cards.panel title="Services" flush class="h-100"><x-shared.health-checks :$checks /></x-shared.cards.panel></div>
        <div class="col-lg-5">
            <x-shared.cards.panel title="Environment" class="h-100">
                <dl class="row mb-0">
                    @foreach ($environment as $label => $value)
                        <dt class="col-5 fw-normal text-secondary">{{ $label }}</dt>
                        <dd class="col-7">{{ $value }}</dd>
                    @endforeach
                </dl>
            </x-shared.cards.panel>
        </div>
    </div>
    <x-shared.list class="mt-3" title="Latest problems" :items="$problems" icon="check2-circle" caption="Latest problems found" :headers="['When', 'Service', 'Details']" empty="No problems recorded in the last 30 days.">
        @foreach ($problems as $problem)
            <tr>
                <td class="text-nowrap">{{ $problem->checked_at->format('M j, g:i A') }}</td>
                <td>{{ ucfirst($problem->component) }}</td>
                <td>{{ $problem->details['message'] ?? '' }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
