@extends('layouts.admin')
@section('title', 'Vouchers')

@section('content')
    <x-shared.page-header title="Vouchers">
        @can('manage-vouchers')
            <a class="btn btn-primary" href="{{ route('admin.vouchers.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>Add voucher</a>
        @endcan
    </x-shared.page-header>
    <x-shared.list :items="$vouchers" icon="ticket-perforated" caption="Vouchers" :headers="['Voucher', 'Discount', 'Points' => 'text-end', 'Claimed' => 'text-end', 'Used' => 'text-end', 'Status', 'Actions' => 'text-end']" empty="No vouchers yet.">
        @foreach ($vouchers as $voucher)
            <tr>
                <td><div class="fw-medium">{{ $voucher->name }}</div><small class="text-secondary">{{ $voucher->code }}{{ $voucher->expires_at ? ', until '.$voucher->expires_at->format('M j, Y') : '' }}</small></td>
                <td class="text-nowrap">{{ $voucher->discountLabel() }}</td>
                <td class="text-end gf-number">{{ $voucher->points_required }}</td>
                <td class="text-end gf-number">{{ $voucher->claims_count }}{{ $voucher->total_quantity ? ' of '.$voucher->total_quantity : '' }}</td>
                <td class="text-end gf-number">{{ $voucher->redeemed_count }}</td>
                <td><x-shared.badges.status :status="$voucher->status" /></td>
                <td class="text-end">
                    @can('manage-vouchers')
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.vouchers.edit', $voucher) }}" aria-label="Edit {{ $voucher->name }}">Edit</a>
                    @endcan
                </td>
            </tr>
        @endforeach
    </x-shared.list>
@endsection
