@extends('layouts.public')
@section('title', 'About')

@section('content')
    <div class="container pt-5">
        <div class="row gy-4 gx-lg-5">
            <div class="col-lg-7">
                <h1 class="gf-page-title mb-3">{{ $about?->title ?: 'About '.config('app.name') }}</h1>
                <p class="fs-5 gf-prewrap">{{ $about?->content ?: config('app.name').' is a neighbourhood grocery store. This site shows what is on the shelves and what it costs, so a trip to the store holds no surprises.' }}</p>
                <a class="btn btn-outline-secondary" href="{{ route('public.contact') }}">Ask us a question</a>
            </div>
            <div class="col-lg-5">
                <section class="card">
                    <div class="card-body p-4">
                        <h2 class="gf-section-title">{{ $membership?->title ?: 'Membership' }}</h2>
                        <p class="gf-prewrap">{{ $membership?->content ?: 'Membership is free. Show your member card at the counter and points are added to your account when you pay.' }}</p>
                        @guest
                            <a class="btn btn-primary" href="{{ route('register') }}">Become a member</a>
                        @endguest
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
