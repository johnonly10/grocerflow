@extends('layouts.admin')
@section('title', 'Website')

@section('content')
    <x-shared.page-header title="Website">
        <a class="btn btn-outline-secondary" href="{{ route('public.home') }}">View website</a>
    </x-shared.page-header>
    <x-shared.forms.errors />
    @foreach (['banners' => $banners, 'promotions' => $promotions] as $type => $items)
        <x-shared.list class="mb-3" :title="ucfirst($type)" :items="$items" icon="image" :caption="ucfirst($type)" :headers="['Title', 'Shown', 'Status', 'Actions' => 'text-end']" :empty="'No '.$type.' yet.'">
            <x-slot:actions><a class="btn btn-sm btn-primary" href="{{ route('admin.website.create', $type) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add {{ Str::singular($type) }}</a></x-slot:actions>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->title }}</td>
                    <td>{{ $item->starts_at?->format('M j, Y') ?? 'Now' }} to {{ $item->ends_at?->format('M j, Y') ?? 'no end' }}</td>
                    <td><x-shared.badges.status :status="$item->is_active ? 'active' : 'inactive'" /></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.website.edit', [$type, $item->id]) }}" aria-label="Edit {{ $item->title }}">Edit</a>
                        <form class="d-inline" method="POST" action="{{ route('admin.website.destroy', [$type, $item->id]) }}" data-confirm="Delete {{ $item->title }}?" data-confirm-button="Delete">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $item->title }}">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </x-shared.list>
    @endforeach
    <x-shared.cards.panel title="Page text">
        <p class="text-secondary">Leave a field empty to use the standard text.</p>
        <form method="POST" action="{{ route('admin.website.sections') }}">
            @csrf
            @method('PUT')
            @foreach (['hero' => 'Top of the home page', 'about' => 'About page', 'membership' => 'Membership, on the About page'] as $key => $label)
                <fieldset class="mb-3">
                    <legend class="fs-6 fw-medium">{{ $label }}</legend>
                    <label class="form-label small" for="{{ $key }}-title">Heading</label>
                    <input class="form-control mb-2" id="{{ $key }}-title" name="sections[{{ $key }}][title]" maxlength="180" value="{{ old("sections.{$key}.title", $sections->get($key)?->title) }}">
                    <label class="form-label small" for="{{ $key }}-content">Text</label>
                    <textarea class="form-control" id="{{ $key }}-content" name="sections[{{ $key }}][content]" rows="3" maxlength="5000">{{ old("sections.{$key}.content", $sections->get($key)?->content) }}</textarea>
                </fieldset>
            @endforeach
            <button class="btn btn-primary">Save text</button>
        </form>
    </x-shared.cards.panel>
@endsection
