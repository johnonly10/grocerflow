@extends(auth()->user()->roletype->layout())
@section('title', $ticket->subject)

@section('content')
    <x-shared.page-header :title="$ticket->subject" :description="$ticket->ticket_number.', sent by '.$ticket->creator->name.' on '.$ticket->created_at->format('M j, g:i A')">
        <x-shared.badges.status :status="$ticket->status->value" />
    </x-shared.page-header>
    <div class="row g-3">
        <div class="col-lg-8">
            <x-shared.cards.panel class="mb-3"><p class="gf-prewrap mb-0">{{ $ticket->description }}</p></x-shared.cards.panel>
            @foreach ($comments as $comment)
                <x-shared.cards.panel class="mb-3">
                    <p class="d-flex flex-wrap align-items-center gap-2 mb-2"><strong class="fw-semibold">{{ $comment->author->name }}</strong> <small class="text-secondary">{{ $comment->created_at->format('M j, g:i A') }}</small>@if ($comment->is_internal) <span class="badge text-warning-emphasis bg-warning-subtle">Internal note</span>@endif</p>
                    <p class="gf-prewrap mb-0">{{ $comment->comment }}</p>
                </x-shared.cards.panel>
            @endforeach
            <x-shared.cards.panel title="Reply">
                <form method="POST" action="{{ route('support.comment', $ticket) }}">
                    @csrf
                    <x-shared.forms.textarea name="comment" label="Message" maxlength="5000" required />
                    @if ($canManage)
                        <x-shared.forms.switch name="is_internal" label="Internal note, hidden from the sender" />
                    @endif
                    <button class="btn btn-primary">Send reply</button>
                </form>
            </x-shared.cards.panel>
        </div>
        @if ($canManage)
            <div class="col-lg-4">
                <x-shared.cards.panel title="Manage ticket">
                    <form method="POST" action="{{ route('it.support.update', $ticket) }}">
                        @csrf
                        @method('PATCH')
                        <x-shared.forms.select name="status" label="Status" :options="collect(App\Enums\TicketStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])" :value="$ticket->status->value" />
                        <x-shared.forms.select name="priority" label="Priority" :options="['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent']" :value="$ticket->priority" />
                        <x-shared.forms.select name="assigned_to" label="Assigned to" :options="$technicians" :value="$ticket->assigned_to" placeholder="Nobody" />
                        <button class="btn btn-primary">Save</button>
                    </form>
                </x-shared.cards.panel>
            </div>
        @endif
    </div>
@endsection
