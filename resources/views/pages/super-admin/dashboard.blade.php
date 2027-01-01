@extends('layouts.super-admin')
@section('title', 'Home')

@section('content')
    <x-shared.page-header :title="'Hello, '.auth()->user()->first_name" :description="'The whole system, '.today()->format('l, F j').'.'" />
    <div class="card gf-stats mb-3">
        <x-shared.cards.stat icon="cash-stack" label="Sales this month" :value="Number::currency((float) $month['revenue'])" note="After refunds" />
        <x-shared.cards.stat icon="receipt" label="Transactions this month" :value="$month['transactions']" />
        <x-shared.cards.stat icon="arrow-counterclockwise" label="Refunds this month" :value="Number::currency((float) $month['refunds'])" />
        <x-shared.cards.stat icon="people" label="Active users" :value="$userCounts->sum()" />
    </div>
    <x-shared.quick-actions :actions="[
        [route('super-admin.users.create'), 'person-plus', 'Add a user', null],
        [route('super-admin.permissions.edit'), 'shield-lock', 'Change permissions', null],
        [route('admin.dashboard'), 'check2-square', 'Decide on requests', null],
        [route('super-admin.reports.index'), 'bar-chart', 'See reports', null],
        [route('super-admin.settings.edit'), 'gear', 'Store settings', null],
    ]" />
    <div class="row g-3">
        <div class="col-xl-8">
            <x-shared.cards.panel title="Sales in the last 30 days" class="h-100">
                <x-shared.charts.revenue :data="$dailyRevenue" label="Sales per day for the last 30 days" />
            </x-shared.cards.panel>
        </div>
        <div class="col-xl-4">
            <x-shared.cards.panel title="Active users by role" flush class="h-100">
                <ul class="list-group list-group-flush">
                    @foreach ($roles as $role)
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="{{ route('super-admin.users.index', ['role' => $role->value]) }}">{{ $role->label() }}</a>
                            <span class="gf-number">{{ $userCounts[$role->value] ?? 0 }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-shared.cards.panel>
        </div>
        <div class="col-12">
            <x-shared.cards.panel title="Recent activity" flush>
                <x-slot:actions><a href="{{ route('super-admin.audit-logs.index') }}">View audit log</a></x-slot:actions>
                @include('pages.super-admin.partials.audit-table', ['logs' => $recentActivity])
            </x-shared.cards.panel>
        </div>
    </div>
@endsection
