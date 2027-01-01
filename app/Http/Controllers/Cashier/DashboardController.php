<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Sales\Sale;
use App\Services\Cashier\ShiftService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ShiftService $shifts): View
    {
        $shift = $shifts->current($request->user());

        return view('pages.cashier.dashboard', [
            'shift' => $shift,
            'shiftSaleCount' => $shift?->sales()->count() ?? 0,
            'recentSales' => Sale::where('cashier_id', $request->user()->id)->latest('sold_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
