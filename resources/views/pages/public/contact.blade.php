@extends('layouts.public')
@section('title', 'Contact')

@section('content')
    <div class="container pt-5">
        <div class="row gy-4 gx-lg-5">
            <div class="col-lg-4">
                <h1 class="gf-page-title mb-3">Contact the store</h1>
                <p class="fs-5 text-secondary">Ask about a product, an order or your membership.</p>
            </div>
            <div class="col-lg-8">
                <x-shared.cards.panel>
                    <form method="POST" action="{{ route('public.contact.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-sm-6"><x-shared.forms.input name="name" label="Name" autocomplete="name" maxlength="120" required /></div>
                            <div class="col-sm-6"><x-shared.forms.input name="email" label="Email" type="email" autocomplete="email" required /></div>
                            <div class="col-sm-6"><x-shared.forms.input name="phone" label="Phone (optional)" type="tel" autocomplete="tel" maxlength="40" /></div>
                            <div class="col-sm-6"><x-shared.forms.input name="subject" label="Subject (optional)" maxlength="180" /></div>
                        </div>
                        <x-shared.forms.textarea name="message" label="Message" rows="6" maxlength="3000" required />
                        <button class="btn btn-primary">Send message</button>
                    </form>
                </x-shared.cards.panel>
            </div>
        </div>
    </div>
@endsection
