{{-- On a phone each row becomes a block; stack="false" keeps a narrow table, such as a receipt, as it is. headers: column label => alignment class, for example ['Product', 'Price' => 'text-end'] --}}
@props(['headers', 'caption', 'stack' => true])

<div class="table-responsive" tabindex="0" role="region" aria-label="{{ $caption }}">
    <table class="table table-hover" @if ($stack) data-stack @endif>
        <caption class="visually-hidden">{{ $caption }}</caption>
        <thead>
            <tr>
                @foreach ($headers as $key => $value)
                    @if (is_int($key))
                        <th scope="col">{{ $value }}</th>
                    @else
                        <th scope="col" class="{{ $value }}">{{ $key }}</th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
