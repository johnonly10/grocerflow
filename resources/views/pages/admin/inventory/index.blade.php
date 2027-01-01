@extends('layouts.admin')
@section('title', 'Inventory')

@section('content')
    <x-shared.page-header title="Inventory" description="Every change comes from a sale, delivery, refund, count, incident or approved adjustment.">
        <a class="btn btn-primary" href="{{ route('admin.inventory.adjustments.index') }}">Stock adjustments</a>
    </x-shared.page-header>
    <x-shared.search-form placeholder="Search by name, SKU or barcode">
        <div class="form-check align-self-center">
            <input class="form-check-input" type="checkbox" name="low" value="1" id="low" @checked(request('low'))>
            <label class="form-check-label" for="low">Low stock only</label>
        </div>
    </x-shared.search-form>
    <x-shared.cards.panel flush class="mb-3">
        @if ($products->isEmpty())
            <x-shared.empty-state icon="box-seam" message="No products found." />
        @else
            <x-shared.table caption="Stock by product" :headers="['Product', 'On hand' => 'text-end', 'Reserved' => 'text-end', 'Quarantined' => 'text-end', 'Available' => 'text-end', 'Minimum' => 'text-end', 'Status']">
                @foreach ($products as $product)
                    @php($available = $product->availableQuantity())
                    <tr>
                        <td><div class="fw-medium">{{ $product->name }}</div><small class="text-secondary">{{ $product->sku }}</small></td>
                        <td class="text-end gf-number">{{ $product->stock->quantity_on_hand }}</td>
                        <td class="text-end gf-number">{{ $product->stock->quantity_reserved }}</td>
                        <td class="text-end gf-number">{{ $product->stock->quantity_quarantined }}</td>
                        <td class="text-end gf-number fw-semibold">{{ $available }}</td>
                        <td class="text-end gf-number">{{ $product->minimum_stock }}</td>
                        <td><x-shared.badges.status :status="$available < 1 ? 'out_of_stock' : ($available <= $product->minimum_stock ? 'low_stock' : 'in_stock')" /></td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
    <div class="mb-4">{{ $products->links() }}</div>
    @if ($expiringBatches->isNotEmpty())
        <x-shared.list class="mb-4" title="Expired or expiring within 30 days" :items="$expiringBatches" caption="Batches close to expiry" :headers="['Product', 'Batch', 'Expires', 'Left' => 'text-end', 'Status']" empty="">
            @foreach ($expiringBatches as $batch)
                <tr>
                    <td>{{ $batch->product->name }}</td>
                    <td>{{ $batch->batch_number ?? 'None' }}</td>
                    <td class="text-nowrap">{{ $batch->expires_at->format('M j, Y') }}</td>
                    <td class="text-end gf-number">{{ $batch->quantity_remaining }}</td>
                    <td>{{ $batch->expires_at->isBefore(today()) ? 'Expired, not for sale' : $batch->expires_at->diffForHumans() }}</td>
                </tr>
            @endforeach
        </x-shared.list>
    @endif
    <x-shared.cards.panel title="Latest movements" flush>
        @if ($movements->isEmpty())
            <x-shared.empty-state message="No stock has moved yet." />
        @else
            <x-shared.table caption="Latest stock movements" :headers="['When', 'Product', 'Type', 'Change' => 'text-end', 'Balance' => 'text-end', 'By']">
                @foreach ($movements as $movement)
                    <tr>
                        <td class="text-nowrap">{{ $movement->occurred_at->format('M j, g:i A') }}</td>
                        <td>{{ $movement->product->name }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $movement->movement_type)) }}</td>
                        <td class="text-end gf-number">{{ sprintf('%+d', $movement->quantity_change) }}</td>
                        <td class="text-end gf-number">{{ $movement->balance_after }}</td>
                        <td>{{ $movement->performer?->name ?? 'System' }}</td>
                    </tr>
                @endforeach
            </x-shared.table>
        @endif
    </x-shared.cards.panel>
@endsection
