<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Sales\Sale;
use App\Services\Shared\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /** Lists the cashier's own sales. A full sale number also finds another cashier's sale, so any cashier can handle a refund. */
    public function index(Request $request): View
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:50']])['search'] ?? null;
        $canRefund = $request->user()->can('request-refund');

        return view('pages.cashier.transactions.index', [
            'sales' => Sale::with('payments')->withSum('items', 'quantity')
                ->where(fn ($query) => $query
                    ->where(fn ($own) => $own->where('cashier_id', $request->user()->id)->when($search, fn ($q) => $q->whereLike('sale_number', "%{$search}%")))
                    ->when($search && $canRefund, fn ($q) => $q->orWhere('sale_number', $search)))
                ->latest('sold_at')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Sale $sale, SettingService $settings): View
    {
        Gate::authorize('view', $sale);

        return view('pages.shared.sales.show', ['layout' => 'layouts.cashier', 'sale' => $sale->load(['items', 'payments', 'cashier', 'customer', 'specialDiscount.card', 'refunds', 'shift', 'authorizations']), 'store' => $settings->all()]);
    }
}
