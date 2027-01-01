@extends(auth()->user()->roletype->layout())
@section('title', 'Help')

@section('content')
    <x-shared.page-header title="Get help" description="Tell the IT team what is wrong. Their answers appear on this page." />
    <div class="row g-3">
        <div class="col-lg-5">
            <x-shared.cards.panel title="New ticket">
                <form method="POST" action="{{ route('support.store') }}">
                    @csrf
                    <x-shared.forms.input name="subject" label="Subject" maxlength="180" required />
                    <div class="row">
                        <div class="col-6"><x-shared.forms.select name="category" label="About" :options="['account' => 'Account', 'hardware' => 'Hardware', 'pos' => 'Point of sale', 'membership' => 'Membership', 'other' => 'Something else']" required /></div>
                        <div class="col-6"><x-shared.forms.select name="priority" label="Priority" :options="['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent']" value="normal" required /></div>
                    </div>
                    <x-shared.forms.textarea name="description" label="What happened?" rows="5" maxlength="5000" required />
                    <button class="btn btn-primary">Send ticket</button>
                </form>
            </x-shared.cards.panel>
        </div>
        <div class="col-lg-7">
            <x-shared.cards.panel title="Your tickets" flush>
                @if ($tickets->isEmpty())
                    <x-shared.empty-state icon="life-preserver" message="You have not sent any tickets." />
                @else
                    <x-shared.table caption="Your tickets" :headers="['Ticket', 'Sent', 'Status']">
                        @foreach ($tickets as $ticket)
                            <tr>
                                <td><a href="{{ route('support.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                                <td class="text-nowrap">{{ $ticket->created_at->format('M j, g:i A') }}</td>
                                <td><x-shared.badges.status :status="$ticket->status->value" /></td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
            <div class="mt-3">{{ $tickets->links() }}</div>
        </div>
    </div>
@endsection
