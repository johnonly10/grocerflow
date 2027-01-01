{{-- Receipt, used by the cashier and store management areas. --}}
@extends($layout)
@section('title', 'Receipt '.$sale->sale_number)

@section('content')
    <x-shared.page-header :title="$sale->sale_number" :description="$sale->sold_at->format('F j, Y, g:i A')">
        <x-shared.badges.status :status="$sale->status" />
        <button type="button" class="btn btn-outline-secondary" data-print><i class="bi bi-printer" aria-hidden="true"></i>Print</button>
        @if ($layout === 'layouts.cashier')
            @can('use-pos')
                <a class="btn btn-primary" href="{{ route('cashier.pos.index') }}">New sale</a>
            @endcan
        @endif
    </x-shared.page-header>
    @if ($layout === 'layouts.cashier' && $sale->status === 'completed' && $sale->change_amount > 0 && $sale->sold_at->isAfter(now()->subMinutes(5)))
        <div class="alert alert-success d-flex justify-content-between align-items-center gf-no-print gf-receipt-width">
            <span>Sale complete. Give this change:</span>
            <strong class="fs-3 gf-number">{{ Number::currency((float) $sale->change_amount) }}</strong>
        </div>
    @endif
    <x-shared.cards.panel flush class="gf-receipt-width">
        <div class="text-center border-bottom p-3">
            <div class="fw-semibold">{{ $store['store_name'] }}</div>
            @foreach (['store_address', 'store_phone'] as $field)
                @if ($store[$field])
                    <div class="small">{{ $store[$field] }}</div>
                @endif
            @endforeach
            @if ($store['store_tax_number'])
                <div class="small">TIN {{ $store['store_tax_number'] }}</div>
            @endif
        </div>
        <x-shared.table :stack="false" caption="Items sold" :headers="['Item', 'Qty' => 'text-end', 'Price' => 'text-end', 'Amount' => 'text-end']">
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if ($item->is_wholesale)<small class="d-block">Wholesale price</small>@endif</td>
                    <td class="text-end gf-number">{{ $item->quantity }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) $item->unit_price) }}</td>
                    <td class="text-end gf-number">{{ Number::currency((float) bcmul($item->unit_price, (string) $item->quantity, 2)) }}</td>
                </tr>
            @endforeach
        </x-shared.table>
        <dl class="row border-top m-0 px-2 py-3">
            @if ($sale->discount_total > 0)
                <dt class="col-7 fw-normal">{{ $sale->specialDiscount ? $sale->specialDiscount->card->discount_type->label().' discount, '.(float) $sale->specialDiscount->rate.'% on basic goods' : 'Voucher discount' }}</dt>
                <dd class="col-5 text-end gf-number">-{{ Number::currency((float) $sale->discount_total) }}</dd>
            @endif
            <dt class="col-7 fs-5">Total</dt>
            <dd class="col-5 fs-5 fw-semibold text-end gf-number">{{ Number::currency((float) $sale->total_amount) }}</dd>
            @if ($sale->tax_total > 0)
                <dt class="col-7 fw-normal">Tax included</dt>
                <dd class="col-5 text-end gf-number">{{ Number::currency((float) $sale->tax_total) }}</dd>
            @endif
            @foreach ($sale->payments as $payment)
                <dt class="col-7 fw-normal">{{ $payment->payment_method->label() }}{{ $payment->provider_reference ? ' ('.$payment->provider_reference.')' : '' }}</dt>
                <dd class="col-5 text-end gf-number">{{ Number::currency((float) $sale->amount_paid) }}</dd>
            @endforeach
            <dt class="col-7 fw-normal">Change</dt>
            <dd class="col-5 text-end gf-number">{{ Number::currency((float) $sale->change_amount) }}</dd>
            @foreach ($sale->refunds->where('status', 'completed') as $refund)
                <dt class="col-7 fw-normal">Refunded {{ $refund->refunded_at->format('M j, Y') }}</dt>
                <dd class="col-5 text-end gf-number">-{{ Number::currency((float) $refund->refund_amount) }}</dd>
            @endforeach
            <dt class="col-7 fw-normal">Cashier</dt>
            <dd class="col-5 text-end">{{ $sale->cashier->name }}</dd>
            @if ($sale->customer)
                <dt class="col-7 fw-normal">Member</dt>
                <dd class="col-5 text-end">{{ $sale->customer->name }}</dd>
            @endif
        </dl>
        @if ($sale->specialDiscount)
            <dl class="row border-top m-0 px-2 py-3">
                <dt class="col-5 fw-normal">Name on the ID</dt>
                <dd class="col-7 text-end">{{ $sale->specialDiscount->holder_name }}</dd>
                <dt class="col-5 fw-normal">ID number</dt>
                <dd class="col-7 text-end">{{ $sale->specialDiscount->card->id_number }}</dd>
                <dt class="col-5 fw-normal">Signature</dt>
                <dd class="col-7 border-bottom">&nbsp;</dd>
            </dl>
        @endif
        @if ($store['receipt_footer'])
            <p class="text-center small border-top m-0 p-3 gf-prewrap">{{ $store['receipt_footer'] }}</p>
        @endif
    </x-shared.cards.panel>
    @if ($layout === 'layouts.cashier' && $sale->status === 'completed')
        <div class="mt-3 gf-no-print gf-receipt-width">
            @if ($sale->authorizations->contains('status', 'pending'))
                <p class="text-secondary">A request for this sale is waiting for approval.</p>
            @else
                @can('request-refund')
                    <a class="btn btn-outline-secondary" href="{{ route('cashier.transactions.refund', $sale) }}">Request a refund</a>
                @endcan
                @if ($sale->shift?->status === 'open' && ! $sale->refunds->contains('status', 'completed') && auth()->user()->can('request-void'))
                    <details class="mt-3">
                        <summary>Cancel the whole sale (void)</summary>
                        <form class="mt-2" method="POST" action="{{ route('cashier.transactions.void', $sale) }}">
                            @csrf
                            <x-shared.forms.input name="reason" label="Reason" maxlength="1000" required />
                            <button class="btn btn-outline-danger">Request a void</button>
                        </form>
                    </details>
                @endif
            @endif
        </div>
    @endif
@endsection
