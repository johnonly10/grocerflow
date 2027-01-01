@extends(auth()->user()->roletype->layout())
@section('title', 'Notifications')

@section('content')
    <x-shared.page-header title="Notifications">
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button class="btn btn-outline-secondary">Mark all as read</button>
        </form>
    </x-shared.page-header>
    <x-shared.cards.panel flush class="gf-form-width">
        @if ($notifications->isEmpty())
            <x-shared.empty-state icon="bell" message="Nothing new." />
        @else
            <div class="list-group list-group-flush">
                @foreach ($notifications as $notification)
                    <a class="list-group-item list-group-item-action d-flex gap-3" href="{{ route('notifications.open', $notification->id) }}">
                        <i @class(['bi', 'bi-bell-fill text-success' => ! $notification->read_at, 'bi-bell text-secondary' => $notification->read_at]) aria-hidden="true"></i>
                        <span>
                            <span @class(['fw-semibold' => ! $notification->read_at])>{{ $notification->data['message'] }}</span>
                            @unless ($notification->read_at)
                                <span class="visually-hidden">(unread)</span>
                            @endunless
                            <small class="d-block text-secondary">{{ $notification->created_at->diffForHumans() }}</small>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </x-shared.cards.panel>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
