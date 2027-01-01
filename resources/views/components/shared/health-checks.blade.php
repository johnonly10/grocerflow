@props(['checks'])

<ul class="list-group list-group-flush">
    @foreach ($checks as $check)
        <li class="list-group-item d-flex justify-content-between align-items-center gap-3">
            <div>
                <div class="fw-medium">{{ $check['label'] }}</div>
                <div class="small text-secondary">{{ $check['detail'] }}</div>
            </div>
            <x-shared.badges.status :status="$check['status']" />
        </li>
    @endforeach
</ul>
