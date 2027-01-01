{{-- Panel with a table, an empty message and page links. items: a collection or paginator. --}}
@props(['items', 'caption', 'headers', 'empty', 'title' => null, 'icon' => 'inbox'])

<x-shared.cards.panel :$title flush {{ $attributes }}>
    @isset($actions)
        <x-slot:actions>{{ $actions }}</x-slot:actions>
    @endisset
    @if ($items->isEmpty())
        <x-shared.empty-state :$icon :message="$empty" />
    @else
        <x-shared.table :$caption :$headers>{{ $slot }}</x-shared.table>
    @endif
</x-shared.cards.panel>
@if ($items instanceof Illuminate\Contracts\Pagination\Paginator)
    <div class="mt-3">{{ $items->links() }}</div>
@endif
