@extends('layouts.admin')
@section('title', 'Loyalty rules')

@section('content')
    <x-shared.page-header title="Loyalty rules" description="Changes apply to sales from now on." />
    <x-shared.forms.errors />
    <form method="POST" action="{{ route('admin.loyalty.update') }}">
        @csrf
        @method('PUT')
        <x-shared.cards.panel title="Earning points" class="mb-3">
            <div class="row">
                <div class="col-6 col-md-3"><x-shared.forms.input name="spend_amount" label="For every (₱)" type="number" step="0.01" min="1" :value="$rule->spend_amount" required /></div>
                <div class="col-6 col-md-3"><x-shared.forms.input name="points_awarded" label="Points earned" type="number" min="0" :value="$rule->points_awarded" required /></div>
            </div>
        </x-shared.cards.panel>
        <x-shared.list title="Tiers" :items="$tiers" caption="Membership tiers" :headers="['Name', 'Points needed', 'Multiplier', 'Benefits']" empty="No tiers.">
            @foreach ($tiers as $tier)
                <tr>
                    @foreach (['name' => ['text', 'Name'], 'minimum_points' => ['number', 'Points needed for'], 'points_multiplier' => ['number', 'Multiplier of'], 'benefits' => ['text', 'Benefits of']] as $field => [$type, $label])
                        <td><input class="form-control gf-cell-input" type="{{ $type }}" @if ($type === 'number') min="0" step="{{ $field === 'points_multiplier' ? '0.01' : '1' }}" @endif name="tiers[{{ $tier->id }}][{{ $field }}]" value="{{ old("tiers.{$tier->id}.{$field}", $tier->{$field}) }}" aria-label="{{ $label }} {{ $tier->name }}" @required($field !== 'benefits')></td>
                    @endforeach
                </tr>
            @endforeach
        </x-shared.list>
        <button class="btn btn-primary mt-3">Save rules</button>
    </form>
@endsection
