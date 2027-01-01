@extends('layouts.super-admin')
@section('title', 'Audit log')

@section('content')
    <x-shared.page-header title="Audit log" description="Who changed what. Entries cannot be edited." />
    <form method="GET" class="d-flex gap-2 mb-3">
        <select name="module" class="form-select w-auto" aria-label="Module">
            <option value="">All modules</option>
            @foreach ($modules as $module)
                <option value="{{ $module }}" @selected(request('module') === $module)>{{ ucfirst($module) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Filter</button>
    </form>
    <x-shared.cards.panel flush>@include('pages.super-admin.partials.audit-table')</x-shared.cards.panel>
    <div class="mt-3">{{ $logs->links() }}</div>
@endsection
