@extends('layouts.admin')
@section('title', $supplier->exists ? 'Edit supplier' : 'Add supplier')

@section('content')
    <x-shared.page-header :title="$supplier->exists ? 'Edit '.$supplier->name : 'Add supplier'" />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" action="{{ $supplier->exists ? route('admin.suppliers.update', $supplier) : route('admin.suppliers.store') }}">
            @csrf
            @if ($supplier->exists)
                @method('PUT')
            @endif
            <div class="row">
                <div class="col-sm-8"><x-shared.forms.input name="name" label="Name" :value="$supplier->name" maxlength="180" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="code" label="Code" :value="$supplier->code" maxlength="40" required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="contact_person" label="Contact person" :value="$supplier->contact_person" maxlength="120" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="phone" label="Phone" type="tel" :value="$supplier->phone" maxlength="40" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="email" label="Email" type="email" :value="$supplier->email" maxlength="255" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="tax_number" label="Tax number (TIN)" :value="$supplier->tax_number" maxlength="80" /></div>
            </div>
            <x-shared.forms.textarea name="address" label="Address" rows="2" :value="$supplier->address" maxlength="1000" />
            <x-shared.forms.textarea name="notes" label="Notes" rows="2" :value="$supplier->notes" maxlength="2000" />
            <x-shared.forms.select name="status" label="Status" :options="['active' => 'Active', 'inactive' => 'Inactive']" :value="$supplier->status" />
            <button class="btn btn-primary">Save supplier</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.suppliers.index') }}">Cancel</a>
        </form>
    </x-shared.cards.panel>
@endsection
