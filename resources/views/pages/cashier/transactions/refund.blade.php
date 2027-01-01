@extends('layouts.cashier')
@section('title', 'Refund '.$sale->sale_number)

@section('content')
    <x-shared.page-header title="Request a refund" :description="$sale->sale_number.', '.$sale->sold_at->format('F j, Y')" />
    <x-shared.forms.errors />
    <form method="POST" action="{{ route('cashier.transactions.refund.store', $sale) }}" class="gf-form-width">
        @csrf
        <x-shared.list :items="$sale->items" caption="Items sold" :headers="['Item', 'Paid' => 'text-end', 'Can be refunded' => 'text-end', 'Refund', 'Goods']" empty="No items.">
            @foreach ($sale->items as $item)
                @php($left = $item->quantity - ($refunded[$item->id] ?? 0))
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $item->line_total) }}</td>
                    <td class="text-end gf-number">{{ $left }} of {{ $item->quantity }}</td>
                    <td><input class="form-control gf-quantity" type="number" min="0" max="{{ $left }}" name="items[{{ $item->id }}][quantity]" value="{{ old("items.{$item->id}.quantity") }}" placeholder="0" aria-label="Refund quantity of {{ $item->product_name }}"></td>
                    <td>
                        <select class="form-select w-auto" name="items[{{ $item->id }}][disposition]" aria-label="What happens to {{ $item->product_name }}">
                            <option value="restock">Back to stock</option>
                            <option value="discard" @selected(old("items.{$item->id}.disposition") === 'discard')>Discard</option>
                        </select>
                    </td>
                </tr>
            @endforeach
        </x-shared.list>
        <div class="mt-3"><x-shared.forms.textarea name="reason" label="Reason" rows="2" maxlength="1000" required /></div>
        <button class="btn btn-primary">Send for approval</button>
        <a class="btn btn-outline-secondary" href="{{ route('cashier.transactions.show', $sale) }}">Cancel</a>
    </form>
@endsection
