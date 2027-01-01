<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loyalty\CustomerProfile;
use App\Services\Customer\LoyaltyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('pages.admin.members.index', [
            'members' => CustomerProfile::with(['user', 'membership.tier', 'loyaltyAccount'])
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q
                    ->whereLike('member_number', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->whereAny(['first_name', 'last_name', 'email'], 'like', "%{$search}%"))))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(CustomerProfile $member): View
    {
        $member->load(['user', 'membership.tier', 'loyaltyAccount']);

        return view('pages.admin.members.show', ['member' => $member, 'transactions' => $member->loyaltyAccount->transactions()->latest('id')->paginate(20)]);
    }

    public function adjust(Request $request, CustomerProfile $member, LoyaltyService $loyalty): RedirectResponse
    {
        $data = $request->validate(['points' => ['required', 'integer', 'not_in:0', 'between:-1000000,1000000'], 'reason' => ['required', 'string', 'max:255']]);
        $loyalty->adjust($member, (int) $data['points'], $data['reason'], $request->user());

        return back()->with('success', 'Points adjusted.');
    }
}
