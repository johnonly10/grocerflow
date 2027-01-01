{{-- Approve and Reject buttons. Shown only to someone who may decide and did not make the request; the server checks both again. --}}
@props(['action', 'permission', 'requester', 'subject', 'pending' => true])

@if ($pending && auth()->user()->can($permission))
    @if ($requester === auth()->id())
        <span class="small text-secondary">Someone else must decide</span>
    @else
        <form class="d-inline-flex gap-1" method="POST" action="{{ $action }}" data-confirm="Save this decision on {{ $subject }}? It cannot be undone." data-confirm-button="Save decision">
            @csrf
            @method('PATCH')
            <button class="btn btn-sm btn-primary" name="decision" value="approve" aria-label="Approve {{ $subject }}">Approve</button>
            <button class="btn btn-sm btn-outline-danger" name="decision" value="reject" aria-label="Reject {{ $subject }}">Reject</button>
        </form>
    @endif
@endif
