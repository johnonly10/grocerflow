@props(['title' => null, 'flush' => false])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title)
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h2 class="mb-0">{{ $title }}</h2>
            {{ $actions ?? '' }}
        </div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">{{ $slot }}</div>
    @endif
</section>
