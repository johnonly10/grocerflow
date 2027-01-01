<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sales\TransactionAuthorization;
use App\Services\Sales\SaleCorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Approval of refunds and voids. */
class AuthorizationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::any(['approve-refund', 'approve-void']) || abort(403);

        return view('pages.admin.authorizations', [
            'authorizations' => TransactionAuthorization::with(['sale', 'requester', 'refund.items.saleItem'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20),
        ]);
    }

    public function decide(Request $request, TransactionAuthorization $authorization, SaleCorrectionService $corrections): RedirectResponse
    {
        Gate::authorize("approve-{$authorization->action_type}");
        $corrections->decide($authorization, $request->user(), $this->isApproval($request));

        return redirect()->route('admin.authorizations.index')->with('success', 'Decision saved.');
    }
}
