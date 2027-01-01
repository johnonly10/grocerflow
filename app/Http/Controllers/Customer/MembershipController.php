<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembershipController extends Controller
{
    public function __invoke(Request $request, LoyaltyService $loyalty): View
    {
        $profile = $loyalty->enroll($request->user())->load(['membership.tier', 'loyaltyAccount']);

        return view('pages.customer.membership', [
            'profile' => $profile,
            'transactions' => $profile->loyaltyAccount->transactions()->latest('occurred_at')->latest('id')->paginate(15),
        ]);
    }
}
