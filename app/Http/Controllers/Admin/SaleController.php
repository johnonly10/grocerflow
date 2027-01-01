<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shared\ReportRequest;
use App\Models\Sales\Sale;
use App\Models\Sales\SaleSpecialDiscount;
use App\Services\Shared\SettingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:50']]);

        return view('pages.admin.sales.index', [
            'sales' => Sale::with(['cashier', 'payments'])
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereLike('sale_number', "%{$search}%"))
                ->latest('sold_at')->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    /** The record of senior citizen and PWD discounts. */
    public function specialDiscounts(ReportRequest $request): View
    {
        $discounts = SaleSpecialDiscount::whereBetween('created_at', [$request->from()->startOfDay(), $request->to()->endOfDay()])
            ->whereHas('sale', fn ($query) => $query->where('status', '!=', 'voided'));

        return view('pages.admin.sales.special-discounts', [
            'from' => $request->from(),
            'to' => $request->to(),
            'total' => (string) (clone $discounts)->sum('discount_amount'),
            'discounts' => $discounts->with(['sale', 'card'])->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    public function show(Sale $sale, SettingService $settings): View
    {
        return view('pages.shared.sales.show', ['layout' => 'layouts.admin', 'sale' => $sale->load(['items', 'payments', 'cashier', 'customer', 'specialDiscount.card', 'refunds']), 'store' => $settings->all()]);
    }
}
