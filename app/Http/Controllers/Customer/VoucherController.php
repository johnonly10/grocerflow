<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Voucher\Voucher;
use App\Services\Customer\LoyaltyService;
use App\Services\Customer\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request, LoyaltyService $loyalty): View
    {
        $profile = $loyalty->enroll($request->user())->load('loyaltyAccount');

        return view('pages.customer.vouchers', [
            'pointsBalance' => $profile->loyaltyAccount->points_balance,
            'vouchers' => Voucher::available()->orderBy('points_required')->orderBy('id')->paginate(12),
            'claims' => $profile->voucherClaims()->with('voucher')->latest('id')->limit(20)->get(),
        ]);
    }

    public function claim(Request $request, Voucher $voucher, LoyaltyService $loyalty, VoucherService $vouchers): RedirectResponse
    {
        $vouchers->claim($loyalty->enroll($request->user()), $voucher);

        return redirect()->route('customer.vouchers.index')->with('success', 'Voucher claimed. Show its code at the counter.');
    }
}
