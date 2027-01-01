@extends('layouts.admin')
@section('title', ucfirst($type))

@section('content')
    <x-shared.page-header :title="ucfirst($type)">
        <a class="btn btn-outline-secondary" href="{{ route('admin.products.index') }}">Back to products</a>
    </x-shared.page-header>
    <x-shared.forms.errors />
    <x-shared.cards.panel title="Add" class="mb-3">
        <form class="d-flex flex-wrap gap-2" method="POST" action="{{ route('admin.catalogue.store', $type) }}">
            @csrf
            <input type="hidden" name="is_active" value="1">
            <input class="form-control w-auto flex-grow-1" name="name" maxlength="120" aria-label="Name" placeholder="Name" required>
            <button class="btn btn-primary">Add</button>
        </form>
    </x-shared.cards.panel>
    <x-shared.list :items="$items" :caption="ucfirst($type)" :headers="['Name and visibility']" empty="Nothing here yet.">
        @foreach ($items as $item)
            <tr>
                <td>
                    <form class="d-flex flex-wrap align-items-center gap-2" method="POST" action="{{ route('admin.catalogue.update', [$type, $item->id]) }}">
                        @csrf
                        @method('PUT')
                        <input class="form-control form-control-sm w-auto flex-grow-1" name="name" value="{{ $item->name }}" maxlength="120" aria-label="Name of {{ $item->name }}" required>
                        <select class="form-select form-select-sm w-auto" name="is_active" aria-label="Visibility of {{ $item->name }}">
                            <option value="1" @selected($item->is_active)>Active</option>
                            <option value="0" @selected(! $item->is_active)>Hidden</option>
                        </select>
                        <button class="btn btn-sm btn-outline-secondary" aria-label="Save {{ $item->name }}">Save</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
