@props(['code', 'title', 'message'])

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body class="d-flex min-vh-100 bg-white">
    <main class="container gf-receipt-width my-auto py-5">
        <span class="gf-brand mb-5"><i class="bi bi-basket2-fill" aria-hidden="true"></i>{{ config('app.name') }}</span>
        <h1>{{ $title }}</h1>
        <p class="fs-5 text-secondary">{{ $message }}</p>
        <a class="btn btn-primary" href="{{ url('/') }}">Go to the home page</a>
        <p class="small text-secondary mt-4 mb-0">Error {{ $code }}</p>
    </main>
</body>
</html>
