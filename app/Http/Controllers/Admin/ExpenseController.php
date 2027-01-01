<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExpenseRequest;
use App\Models\Finance\Expense;
use App\Models\Finance\ExpenseCategory;
use App\Services\Admin\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private ExpenseService $expenses) {}

    public function index(): View
    {
        return view('pages.admin.expenses', [
            'expenses' => Expense::with(['category', 'recorder'])->latest('expense_date')->latest('id')->paginate(20),
            'categories' => ExpenseCategory::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
            'paymentMethods' => collect(PaymentMethod::cases())->mapWithKeys(fn ($method) => [$method->value => $method->label()]),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $this->expenses->record($request->user(), $request->validated());

        return redirect()->route('admin.expenses.index')->with('success', 'Expense recorded and sent for approval.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        ExpenseCategory::create($request->validateWithBag('category', ['name' => ['required', 'string', 'max:100', 'unique:expense_categories']]));

        return redirect()->route('admin.expenses.index')->with('success', 'Category added.');
    }

    public function decide(Request $request, Expense $expense): RedirectResponse
    {
        $this->expenses->decide($expense, $request->user(), $this->isApproval($request));

        return back()->with('success', 'Decision saved.');
    }
}
