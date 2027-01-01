@extends('layouts.super-admin')
@section('title', 'Settings')

@section('content')
    <x-shared.page-header title="Settings" description="Store details appear on receipts." />
    <x-shared.cards.panel class="gf-form-width">
        <form method="POST" action="{{ route('super-admin.settings.update') }}">
            @csrf
            @method('PUT')
            <x-shared.forms.input name="store_name" label="Store name" :value="$settings['store_name']" maxlength="120" required />
            <x-shared.forms.textarea name="store_address" label="Address" rows="2" :value="$settings['store_address']" maxlength="500" />
            <div class="row">
                <div class="col-sm-6"><x-shared.forms.input name="store_phone" label="Phone" type="tel" :value="$settings['store_phone']" maxlength="40" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="store_tax_number" label="Tax number (TIN)" :value="$settings['store_tax_number']" maxlength="80" /></div>
                <div class="col-sm-6"><x-shared.forms.input name="tax_rate" label="Tax rate (%)" type="number" step="0.01" min="0" max="100" :value="$settings['tax_rate']" hint="Shelf prices already include this tax. Use 0 for no tax." required /></div>
            </div>
            <div class="row">
                <div class="col-sm-6"><x-shared.forms.input name="special_discount_rate" label="Senior citizen and PWD discount (%)" type="number" step="0.01" min="0" max="100" :value="$settings['special_discount_rate']" hint="On products marked as basic goods. The law sets 5%." required /></div>
                <div class="col-sm-6"><x-shared.forms.input name="special_discount_weekly_limit" label="Weekly limit per ID (₱)" type="number" step="0.01" min="0" :value="$settings['special_discount_weekly_limit']" hint="The law sets ₱125, which is 5% of ₱2,500." required /></div>
            </div>
            <x-shared.forms.textarea name="receipt_footer" label="Text at the bottom of receipts" rows="2" :value="$settings['receipt_footer']" maxlength="500" />
            <button class="btn btn-primary">Save settings</button>
        </form>
    </x-shared.cards.panel>
@endsection
