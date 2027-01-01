@extends('layouts.admin')
@section('title', 'Report incident')

@section('content')
    <x-shared.page-header title="Report incident" />
    <x-shared.forms.errors />
    <x-shared.cards.panel>
        <form method="POST" action="{{ route('admin.incidents.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-sm-4"><x-shared.forms.select name="incident_type" label="Type" :options="collect(App\Models\Inventory\InventoryIncident::TYPES)->mapWithKeys(fn ($type) => [$type => ucfirst($type)])" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="occurred_at" label="When" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required /></div>
                <div class="col-sm-4"><x-shared.forms.input name="location" label="Where" maxlength="160" /></div>
            </div>
            <x-shared.line-items :$products />
            <x-shared.forms.textarea name="description" label="What happened" rows="3" maxlength="3000" required />
            <x-shared.forms.input name="photos[]" label="Photos" type="file" accept=".jpg,.jpeg,.png,.webp" hint="Up to 5 images of 4 MB each." multiple />
            <button class="btn btn-primary">Send report</button>
        </form>
    </x-shared.cards.panel>
@endsection
