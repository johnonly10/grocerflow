@extends('layouts.admin')
@section('title', $voucher->exists ? 'Edit voucher' : 'Add voucher')

@section('content')
    <x-shared.page-header :title="$voucher->exists ? 'Edit '.$voucher->name : 'Add voucher'" />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" action="{{ $voucher->exists ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store') }}">
            @csrf
            @if ($voucher->exists)
                @method('PUT')
            @endif
            <div class="row">
                <div class="col-sm-8"><x-shared.forms.input name="name" label="Name" :value="$voucher->name" maxlength="160" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="code" label="Code" :value="$voucher->code" maxlength="60" hint="For your own records." required /></div>
                <div class="col-12"><x-shared.forms.textarea name="description" label="Description" rows="2" :value="$voucher->description" maxlength="1000" /></div>
                <div class="col-sm-4"><x-shared.forms.select name="discount_type" label="Discount type" :options="['fixed' => 'Amount (₱)', 'percent' => 'Percent (%)']" :value="$voucher->discount_type" /></div>
                <div class="col-sm-4"><x-shared.forms.input name="discount_value" label="Discount" type="number" step="0.01" min="0.01" :value="$voucher->discount_value" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="minimum_spend" label="Minimum purchase (₱)" type="number" step="0.01" min="0" :value="$voucher->minimum_spend" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="points_required" label="Points to claim" type="number" min="0" :value="$voucher->points_required" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="total_quantity" label="Total available" type="number" min="1" :value="$voucher->total_quantity" hint="Empty means no limit." /></div>
                <div class="col-sm-4"><x-shared.forms.input name="per_customer_limit" label="Limit per member" type="number" min="1" :value="$voucher->per_customer_limit" hint="Empty means no limit." /></div>
                <div class="col-sm-4"><x-shared.forms.input name="starts_at" label="Starts" type="datetime-local" :value="$voucher->starts_at?->format('Y-m-d\TH:i')" /></div>
                <div class="col-sm-4"><x-shared.forms.input name="expires_at" label="Expires" type="datetime-local" :value="$voucher->expires_at?->format('Y-m-d\TH:i')" /></div>
                <div class="col-sm-4"><x-shared.forms.select name="status" label="Status" :options="['draft' => 'Draft', 'active' => 'Active', 'inactive' => 'Inactive']" :value="$voucher->status" /></div>
            </div>
            <button class="btn btn-primary">Save voucher</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.vouchers.index') }}">Cancel</a>
        </form>
    </x-shared.cards.panel>
@endsection
