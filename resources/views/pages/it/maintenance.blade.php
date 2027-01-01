@extends('layouts.it')
@section('title', 'Maintenance')

@section('content')
    <x-shared.page-header title="Maintenance" />
    <div class="row g-3">
        <div class="col-xl-4">
            <x-shared.cards.panel title="Schedule work">
                <form method="POST" action="{{ route('it.maintenance.store') }}">
                    @csrf
                    <x-shared.forms.input name="maintenance_type" label="Type" maxlength="80" placeholder="For example, Update" required />
                    <x-shared.forms.input name="component" label="Equipment or system" maxlength="120" />
                    <x-shared.forms.input name="scheduled_at" label="When" type="datetime-local" required />
                    <x-shared.forms.textarea name="description" label="What needs to be done" rows="3" maxlength="3000" required />
                    <button class="btn btn-primary">Schedule</button>
                </form>
            </x-shared.cards.panel>
        </div>
        <div class="col">
            @error('result_notes')
                <div class="alert alert-danger" role="alert">{{ $message }}</div>
            @enderror
            <x-shared.list :items="$records" icon="tools" caption="Maintenance records" :headers="['Work', 'When', 'By', 'Status']" empty="No maintenance recorded.">
                @foreach ($records as $record)
                    <tr>
                        <td>
                            <div class="fw-medium">{{ $record->maintenance_type }}{{ $record->component ? ', '.$record->component : '' }}</div>
                            <div class="small text-secondary text-break">{{ $record->description }}</div>
                            @if ($record->result_notes)
                                <div class="small text-break">Result: {{ $record->result_notes }}</div>
                            @endif
                            @if ($record->status === 'scheduled')
                                <form class="d-flex gap-2 mt-2" method="POST" action="{{ route('it.maintenance.complete', $record) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input class="form-control form-control-sm" name="result_notes" maxlength="3000" placeholder="Result" aria-label="Result of {{ $record->maintenance_type }}" required>
                                    <button class="btn btn-sm btn-outline-primary">Complete</button>
                                </form>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ ($record->completed_at ?? $record->scheduled_at)->format('M j, Y, g:i A') }}</td>
                        <td>{{ $record->performer?->name ?? 'Unknown' }}</td>
                        <td><x-shared.badges.status :status="$record->status" /></td>
                    </tr>
                @endforeach
            </x-shared.list>
        </div>
    </div>
@endsection
