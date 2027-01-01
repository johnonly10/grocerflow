@extends('layouts.cashier')
@section('title', 'Sell')

@push('styles')
    @vite('resources/css/cashier/pos.css')
@endpush
@push('scripts')
    @vite('resources/js/cashier/pos.js')
@endpush

@section('content')
    <h1 class="visually-hidden">Sell</h1>
    <div class="row g-4" data-pos data-products-url="{{ route('cashier.pos.products') }}" data-checkout-url="{{ route('cashier.pos.checkout') }}" data-discount-url="{{ route('cashier.pos.discount') }}">
        <section class="col-lg-7" aria-label="Products">
            <label class="form-label" for="pos-search">Scan a barcode, or type a product name</label>
            <div class="gf-search">
                <i class="bi bi-upc-scan" aria-hidden="true"></i>
                <input id="pos-search" data-pos-search type="search" class="form-control form-control-lg" maxlength="100" autocomplete="off" autofocus>
            </div>
            <p class="my-2" data-pos-status role="status">Loading products</p>
            <div class="gf-product-grid" data-pos-grid>
                @for ($tile = 0; $tile < 9; $tile++)
                    <div class="gf-skeleton" aria-hidden="true"></div>
                @endfor
            </div>
        </section>
        <section class="col-lg-5" aria-label="Cart" id="cart">
            <form class="card gf-cart" data-pos-form>
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2 class="mb-0">Cart</h2>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-pos-clear disabled>Clear cart</button>
                </div>
                <div class="gf-cart-body">
                    <div data-pos-lines></div>
                    <details data-pos-extra>
                        <summary>Member card{{ auth()->user()->can('redeem-vouchers') ? ' or voucher' : '' }}</summary>
                        <x-shared.forms.input name="member_number" label="Member number" maxlength="50" autocomplete="off" hint="Scan the member card, or type the number." />
                        @can('redeem-vouchers')
                            <x-shared.forms.input name="voucher_code" label="Voucher code" maxlength="40" autocomplete="off" hint="Scan or type the code, then press Enter." />
                        @endcan
                    </details>
                    <details data-pos-extra>
                        <summary>Senior citizen or PWD discount</summary>
                        <x-shared.forms.select name="special_type" label="Discount for" placeholder="None" :options="collect(App\Enums\SpecialDiscountType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" />
                        <div data-pos-special hidden>
                            <p class="text-secondary">Check the ID and the purchase booklet first.</p>
                            <x-shared.forms.input name="special_id_number" label="ID number" maxlength="50" autocomplete="off" />
                            <x-shared.forms.input name="special_holder_name" label="Name on the ID" maxlength="150" autocomplete="off" />
                            <x-shared.forms.input name="special_used_elsewhere" label="Discount used at other stores this week (₱)" type="number" inputmode="decimal" step="0.01" min="0" hint="Add it up from the booklet. Discounts from this store are counted for you." />
                        </div>
                    </details>
                </div>
                <div class="gf-cart-pay">
                    <p class="text-danger mb-1" role="alert" data-pos-discount-error></p>
                    <p class="d-flex justify-content-between mb-1" data-pos-discount-row hidden><span data-pos-discount-name></span> <output class="gf-number" data-pos-discount></output></p>
                    <div class="d-flex justify-content-between align-items-baseline mb-2">
                        <span class="fw-semibold">Total</span>
                        <output class="gf-cart-total gf-number" data-pos-total>₱0.00</output>
                    </div>
                    <fieldset class="mb-3">
                        <legend class="visually-hidden">How the customer pays</legend>
                        <div class="gf-methods">
                            @foreach ($paymentMethods as $method)
                                <input class="btn-check" type="radio" name="payment_method" id="payment-{{ $method->value }}" value="{{ $method->value }}" @checked($loop->first)>
                                <label class="btn btn-outline-primary" for="payment-{{ $method->value }}">{{ $method->label() }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div data-pos-cash>
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-7">
                                <label class="form-label mb-1" for="amount_tendered">Cash received (₱)</label>
                                <input class="form-control form-control-lg gf-number" id="amount_tendered" name="amount_tendered" type="number" inputmode="decimal" step="0.01" min="0">
                            </div>
                            <div class="col-5 text-end">
                                <span data-pos-change-label>Change</span>
                                <output class="gf-change gf-number" data-pos-change>₱0.00</output>
                            </div>
                        </div>
                        <div class="gf-quick-cash mb-3" data-pos-quick-cash role="group" aria-label="Cash received"></div>
                    </div>
                    <div data-pos-reference hidden>
                        <x-shared.forms.input name="provider_reference" label="Payment reference number" maxlength="120" autocomplete="off" />
                    </div>
                    <button class="btn btn-primary btn-lg w-100" data-pos-submit disabled>Complete sale</button>
                </div>
            </form>
        </section>
        <a class="gf-cart-bar btn btn-primary btn-lg d-lg-none" href="#cart" data-pos-bar hidden><span data-pos-bar-count></span><span class="gf-number" data-pos-bar-total></span><span>Go to cart <i class="bi bi-arrow-down" aria-hidden="true"></i></span></a>
    </div>
@endsection
