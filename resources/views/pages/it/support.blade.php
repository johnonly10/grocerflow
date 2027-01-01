@extends('layouts.it')
@section('title', 'Support tickets')

@section('content')
    <x-shared.page-header title="Support tickets" />
    <form method="GET" class="d-flex gap-2 mb-3">
        <select name="status" class="form-select w-auto" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (App\Enums\TicketStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Filter</button>
    </form>
    <x-shared.cards.panel flush>
        @if ($tickets->isEmpty())
            <x-shared.empty-state icon="life-preserver" message="No tickets found." />
        @else
            <x-shared.table caption="Support tickets" :headers="['Ticket', 'From', 'Category', 'Priority', 'Assigned to', 'Status']">
                @foreach ($tickets as $ticket)
                    <tr>
                        <td><a href="{{ route('support.show', $ticket) }}">{{ $ticket->subject }}</a><br><small class="text-secondary">{{ $ticket->ticket_number }}</small></td>
                        <td>{{ $ticket->creator->name }}</td>
                        <td>{{ ucfirst($ticket->category) }}</td>
                        <td><x-shared.badges.status :status="$ticket->priority" /></td>
                        <td>{{ $ticket->assignee?->name ?? 'Nobody' }}</td>
                        <td><x-shared.badges.status :status="$ticket->status->value" /></td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
    <div class="mt-3">{{ $tickets->links() }}</div>
@endsection
