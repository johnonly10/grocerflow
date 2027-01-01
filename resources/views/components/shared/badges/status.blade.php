@props(['status'])

@php
    $color = match ($status) {
        'completed', 'applied', 'approved', 'received', 'redeemed', 'resolved', 'active', 'healthy', 'open_shift', 'in_stock', 'claimed', 'ready_to_use' => 'success',
        'pending', 'verified', 'scheduled', 'low_stock', 'high' => 'warning',
        'processing', 'running', 'in_progress', 'partially_received', 'ordered', 'open' => 'info',
        'rejected', 'failed', 'voided', 'failing', 'out_of_stock', 'urgent' => 'danger',
        default => 'secondary',
    };
@endphp

<span class="badge gf-status text-{{ $color }}-emphasis bg-{{ $color }}-subtle">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
