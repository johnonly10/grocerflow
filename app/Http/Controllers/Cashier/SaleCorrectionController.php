<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\RefundRequest;
use App\Models\Sales\Sale;
use App\Services\Sales\SaleCorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Any cashier may request a refund, because goods come back on other shifts. Only the cashier who made the sale may void it. */
class SaleCorrectionController extends Controller
{
    public function __construct(private SaleCorrectionService $corrections) {}

    public function create(Sale $sale): View
    {
        return view('pages.cashier.transactions.refund', ['sale' => $sale->load('items'), 'refunded' => $this->corrections->refundedQuantities($sale, ['completed'])]);
    }

    public function refund(RefundRequest $request, Sale $sale): RedirectResponse
    {
        $this->corrections->requestRefund($sale, $request->user(), $request->validated());

        return redirect()->route('cashier.transactions.show', $sale)->with('success', 'Refund sent for approval. Pay the customer after it is approved.');
    }

    public function void(Request $request, Sale $sale): RedirectResponse
    {
        Gate::authorize('view', $sale);
        $this->corrections->requestVoid($sale, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:1000']])['reason']);

        return redirect()->route('cashier.transactions.show', $sale)->with('success', 'Void sent for approval.');
    }
}
