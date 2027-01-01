@extends('layouts.admin')
@section('title', 'Senior citizen and PWD discounts')

@section('content')
    <x-shared.page-header title="Senior citizen and PWD discounts" :description="$from->format('M j, Y').' to '.$to->format('M j, Y').', total '.Number::currency((float) $total)">
        <button type="button" class="btn btn-outline-secondary" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print</button>
    </x-shared.page-header>
    <form method="GET" class="row g-2 align-items-start gf-no-print">
        <div class="col-6 col-md-auto"><x-shared.forms.input name="from" label="From" type="date" :value="$from->toDateString()" /></div>
        <div class="col-6 col-md-auto"><x-shared.forms.input name="to" label="To" type="date" :value="$to->toDateString()" /></div>
        <div class="col-auto"><span class="form-label d-none d-md-block">&nbsp;</span><button class="btn btn-primary mb-3">Show</button></div>
    </form>
    <x-shared.list :items="$discounts" icon="person-check" caption="Discounts given" :headers="['Sale', 'Name', 'ID', 'Basic goods' => 'text-end', 'Discount' => 'text-end']" empty="No discounts in this period.">
        @foreach ($discounts as $discount)
            <tr>
                <td><a href="{{ route('admin.sales.show', $discount->sale) }}">{{ $discount->sale->sale_number }}</a><br><small class="text-secondary">{{ $discount->created_at->format('M j, Y, g:i A') }}</small></td>
                <td>{{ $discount->holder_name }}</td>
                <td>{{ $discount->card->discount_type->label() }}<br><small class="text-secondary">{{ $discount->card->id_number }}</small></td>
                <td class="text-end gf-number">{{ Number::currency((float) $discount->eligible_amount) }}</td>
                <td class="text-end gf-number">{{ Number::currency((float) $discount->discount_amount) }}</td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
