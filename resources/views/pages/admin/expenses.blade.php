@extends('layouts.admin')
@section('title', 'Expenses')

@section('content')
    <x-shared.page-header title="Expenses" description="Approved expenses count in the financial report." />
    <div class="row g-3">
        <div class="col-xl-4">
            <x-shared.cards.panel title="Record an expense" class="mb-3">
                <form method="POST" action="{{ route('admin.expenses.store') }}">
                    @csrf
                    <x-shared.forms.select name="expense_category_id" label="Category" :options="$categories" placeholder="Choose a category" required />
                    <x-shared.forms.input name="description" label="Description" maxlength="200" required />
                    <div class="row">
                        <div class="col-6"><x-shared.forms.input name="amount" label="Amount (₱)" type="number" step="0.01" min="0.01" required /></div>
                        <div class="col-6"><x-shared.forms.input name="expense_date" label="Date" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
                        <div class="col-6"><x-shared.forms.select name="payment_method" label="Paid by" :options="$paymentMethods" placeholder="Not set" /></div>
                        <div class="col-6"><x-shared.forms.input name="reference_number" label="Receipt number" maxlength="100" /></div>
                    </div>
                    <button class="btn btn-primary">Send for approval</button>
                </form>
            </x-shared.cards.panel>
            <x-shared.cards.panel title="Add a category">
                <form class="d-flex gap-2" method="POST" action="{{ route('admin.expenses.categories.store') }}">
                    @csrf
                    <input class="form-control" name="name" maxlength="100" placeholder="For example, Electricity" aria-label="Category name" required>
                    <button class="btn btn-outline-primary">Add</button>
                </form>
                @error('name', 'category')
                    <p class="text-danger small mb-0 mt-2" role="alert">{{ $message }}</p>
                @enderror
            </x-shared.cards.panel>
        </div>
        <div class="col">
            <x-shared.list :items="$expenses" icon="wallet2" caption="Expenses" :headers="['Expense', 'Amount' => 'text-end', 'Recorded by', 'Status', 'Actions' => 'text-end']" empty="No expenses yet.">
                @foreach ($expenses as $expense)
                    <tr>
                        <td><div class="fw-medium">{{ $expense->description }}</div><small class="text-secondary">{{ $expense->category->name }}, {{ $expense->expense_date->format('M j, Y') }}</small></td>
                        <td class="text-end gf-number">{{ Number::currency((float) $expense->amount) }}</td>
                        <td>{{ $expense->recorder->name }}</td>
                        <td><x-shared.badges.status :status="$expense->status" /></td>
                        <td class="text-end text-nowrap"><x-shared.decision-form :action="route('admin.expenses.decide', $expense)" permission="approve-expense" :requester="$expense->recorded_by" :pending="$expense->status === 'pending'" :subject="$expense->description" /></td>
                    </tr>
                @endforeach
            </x-shared.list>
        </div>
    </div>
@endsection
