@if ($logs->isEmpty())
    <x-shared.empty-state icon="journal-text" message="No activity recorded yet." />
@else
    <x-shared.table caption="Audit log entries" :headers="['When', 'Who', 'Action', 'Record', 'Changes']">
        @foreach ($logs as $log)
            <tr>
                <td class="text-nowrap">{{ $log->created_at->format('M j, g:i A') }}</td>
                <td>{{ $log->user?->name ?? 'System' }}</td>
                <td>{{ ucfirst(str_replace(['.', '_'], ' ', $log->action)) }}</td>
                <td class="text-nowrap">{{ $log->auditable_type ? Str::headline($log->auditable_type).' #'.$log->auditable_id : '' }}</td>
                <td>
                    @if ($log->old_values || $log->new_values)
                        <details>
                            <summary>View</summary>
                            <pre class="small gf-prewrap mb-0">{{ json_encode(array_filter(['before' => $log->old_values, 'after' => $log->new_values]), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-shared.table>
@endif
