@extends('layouts.it')
@section('title', 'Backups')

@section('content')
    <x-shared.page-header title="Backups" description="The newest 14 are kept on this computer. Download a copy to another place regularly.">
        <form method="POST" action="{{ route('it.backups.store') }}">
            @csrf
            <button class="btn btn-primary">Back up now</button>
        </form>
    </x-shared.page-header>
    <x-shared.list :items="$backups" icon="database-down" caption="Backups" :headers="['Backup', 'Started by', 'Size' => 'text-end', 'Status', 'Actions' => 'text-end']" empty="No backups yet.">
        @foreach ($backups as $backup)
            <tr>
                <td>{{ $backup->file_name }}<br><small class="text-secondary">{{ $backup->started_at->format('M j, Y, g:i A') }}</small></td>
                <td>{{ $backup->initiator?->name ?? 'Schedule' }}</td>
                <td class="text-end gf-number">{{ $backup->file_size ? Number::fileSize($backup->file_size) : '' }}</td>
                <td><x-shared.badges.status :status="$backup->status" />@if ($backup->failure_reason)<br><small class="text-secondary">{{ $backup->failure_reason }}</small>@endif</td>
                <td class="text-end">
                    @if ($backup->status === 'completed')
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('it.backups.download', $backup) }}" aria-label="Download {{ $backup->file_name }}">Download</a>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
