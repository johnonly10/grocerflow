{{-- data: revenue keyed by date --}}
@props(['data', 'label'])

@if ($data->sum() > 0)
    <div class="gf-chart">
        <canvas role="img" aria-label="{{ $label }}. Total {{ Number::currency($data->sum()) }}."
            data-chart="{{ json_encode(['labels' => $data->keys()->map(fn ($day) => Illuminate\Support\Carbon::parse($day)->format('M j')), 'values' => $data->values()]) }}"></canvas>
    </div>
@else
    <x-shared.empty-state icon="bar-chart" message="No sales in this period." />
@endif
