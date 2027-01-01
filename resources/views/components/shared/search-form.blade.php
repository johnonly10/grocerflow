@props(['placeholder' => 'Search', 'action' => url()->current()])

<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'd-flex flex-wrap gap-2 mb-3 gf-no-print']) }}>
    <div class="gf-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="search" value="{{ request('search') }}" maxlength="100" class="form-control" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </div>
    {{ $slot }}
    <button class="btn btn-outline-primary">Search</button>
    @if (array_filter(request()->except('page')))
        <a class="btn btn-link" href="{{ $action }}">Show all</a>
    @endif
</form>
