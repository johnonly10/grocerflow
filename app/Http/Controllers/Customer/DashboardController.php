<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Sales\Sale;
use App\Services\Customer\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, LoyaltyService $loyalty): View
    {
        return view('pages.customer.dashboard', [
            'profile' => $loyalty->enroll($request->user())->load(['membership.tier', 'loyaltyAccount']),
            'purchases' => Sale::where('customer_id', $request->user()->id)->withSum('items', 'quantity')->latest('sold_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
