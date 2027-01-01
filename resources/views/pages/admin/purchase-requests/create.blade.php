@extends('layouts.admin')
@section('title', 'New purchase request')

@section('content')
    <x-shared.page-header title="New purchase request" :description="$lines ? 'Filled in with products that are running low.' : null" />
    <x-shared.forms.errors />
    <x-shared.cards.panel>
        <form method="POST" action="{{ route('admin.purchase-requests.store') }}">
            @csrf
            <x-shared.line-items :$products :$lines with-cost />
            <x-shared.forms.textarea name="reason" label="Reason" rows="2" maxlength="1000" />
            <button class="btn btn-primary">Send for review</button>
        </form>
    </x-shared.cards.panel>
@endsection
