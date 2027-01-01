@extends('layouts.admin')
@section('title', 'Inquiries')

@section('content')
    <x-shared.page-header title="Customer inquiries" description="Messages from the website contact form." />
    @forelse ($inquiries as $inquiry)
        <x-shared.cards.panel class="mb-3">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <h2 class="mb-1">{{ $inquiry->subject ?: 'No subject' }}</h2>
                    <p class="small text-secondary">{{ $inquiry->name }}, <a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a>{{ $inquiry->phone ? ', '.$inquiry->phone : '' }}, {{ $inquiry->created_at->format('M j, g:i A') }}</p>
                </div>
                <div><x-shared.badges.status :status="$inquiry->status" /></div>
            </div>
            <p class="gf-prewrap mb-0">{{ $inquiry->message }}</p>
            @if ($inquiry->status === 'pending')
                @can('manage-contact-inquiries')
                    <form class="mt-3" method="POST" action="{{ route('admin.inquiries.resolve', $inquiry) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-outline-primary">Mark as resolved</button>
                    </form>
                @endcan
            @endif
        </x-shared.cards.panel>
    @empty
        <x-shared.cards.panel><x-shared.empty-state icon="envelope" message="No messages yet." /></x-shared.cards.panel>
    @endforelse
    {{ $inquiries->links() }}
@endsection
