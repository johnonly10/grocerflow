@extends('layouts.admin')
@section('title', 'New purchase order')

@section('content')
    <x-shared.page-header title="New purchase order" :description="$source ? 'From request '.$source->request_number : null" />
    <x-shared.forms.errors />
    <x-shared.cards.panel>
        @if ($suppliers->isEmpty())
            <x-shared.empty-state icon="truck" message="Add an active supplier before creating an order." />
        @else
            <form method="POST" action="{{ route('admin.purchase-orders.store') }}">
                @csrf
                @if ($source)
                    <input type="hidden" name="purchase_request_id" value="{{ $source->id }}">
                @endif
                <div class="row">
                    <div class="col-sm-6"><x-shared.forms.select name="supplier_id" label="Supplier" :options="$suppliers" placeholder="Choose a supplier" required /></div>
                    <div class="col-sm-6"><x-shared.forms.input name="expected_delivery_date" label="Expected delivery" type="date" :min="today()->toDateString()" /></div>
                </div>
                <x-shared.line-items :$products :$lines with-cost />
                <x-shared.forms.textarea name="notes" label="Notes" rows="2" maxlength="1000" />
                <button class="btn btn-primary">Send for approval</button>
            </form>
        @endif
    </x-shared.cards.panel>
@endsection
