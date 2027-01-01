@extends('layouts.admin')
@section('title', 'Stock adjustments')

@section('content')
    <x-shared.page-header title="Stock adjustments" description="A second person approves each request before stock changes.">
    </x-shared.page-header>
    <div class="row g-3">
        @can('request-inventory-adjustment')
            <div class="col-xl-4">
                <x-shared.cards.panel title="Request an adjustment">
                    <form method="POST" action="{{ route('admin.inventory.adjustments.store') }}">
                        @csrf
                        <x-shared.forms.select name="product_id" label="Product" :options="$products" placeholder="Choose a product" required />
                        <x-shared.forms.select name="adjustment_type" label="Type" :options="collect(App\Models\Inventory\InventoryAdjustment::TYPES)->mapWithKeys(fn ($type) => [$type => ucfirst(str_replace('_', ' ', $type))])" required />
                        <x-shared.forms.input name="quantity_change" label="Quantity change" type="number" step="1" hint="Use a minus sign to remove stock, for example -3." required />
                        <x-shared.forms.textarea name="reason" label="Reason" rows="3" maxlength="1000" required />
                        <button class="btn btn-primary">Send for approval</button>
                    </form>
                </x-shared.cards.panel>
            </div>
        @endcan
        <div class="col">
            <x-shared.cards.panel title="Requests" flush>
                @if ($adjustments->isEmpty())
                    <x-shared.empty-state message="No adjustments yet." />
                @else
                    <x-shared.table caption="Stock adjustment requests" :headers="['Product', 'Change' => 'text-end', 'Requested by', 'Status', 'Actions' => 'text-end']">
                        @foreach ($adjustments as $adjustment)
                            <tr>
                                <td><div class="fw-medium">{{ $adjustment->product->name }}</div><small class="text-secondary text-break">{{ $adjustment->reason }}</small></td>
                                <td class="text-end gf-number">{{ sprintf('%+d', $adjustment->quantity_change) }}</td>
                                <td>{{ $adjustment->requester->name }}<br><small class="text-secondary">{{ $adjustment->created_at->format('M j, g:i A') }}</small></td>
                                <td><x-shared.badges.status :status="$adjustment->status" /></td>
                                <td class="text-end text-nowrap">
                                    <x-shared.decision-form :action="route('admin.inventory.adjustments.decide', $adjustment)" permission="approve-inventory-adjustment" :requester="$adjustment->requested_by" :pending="$adjustment->status === 'pending'" :subject="$adjustment->product->name.' ('.sprintf('%+d', $adjustment->quantity_change).')'" />
                                </td>
                            </tr>
                        @endforeach
                    </x-shared.table>
                @endif
            </x-shared.cards.panel>
            <div class="mt-3">{{ $adjustments->links() }}</div>
        </div>
    </div>
@endsection
