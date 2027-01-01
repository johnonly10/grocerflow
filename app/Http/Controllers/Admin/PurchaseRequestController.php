<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PurchaseRequestRequest;
use App\Models\Procurement\PurchaseRequest;
use App\Models\Product\Product;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function __construct(private ProcurementService $procurement) {}

    public function index(): View
    {
        return view('pages.admin.purchase-requests.index', ['requests' => PurchaseRequest::with('requester')->withCount('items')->latest('id')->paginate(20)]);
    }

    /** Starts with the products that are running low. */
    public function create(): View
    {
        return view('pages.admin.purchase-requests.create', [
            'products' => Product::options(),
            'lines' => Product::active()->lowStock()->withAvailability()->orderBy('name')->limit(20)->get()->map(fn (Product $product) => [
                'product_id' => $product->id,
                'quantity' => max(1, $product->minimum_stock * 2 - $product->availableQuantity()),
                'unit_cost' => $product->cost_price,
            ])->all(),
        ]);
    }

    public function store(PurchaseRequestRequest $request): RedirectResponse
    {
        return redirect()->route('admin.purchase-requests.show', $this->procurement->requestPurchase($request->user(), $request->validated()))->with('success', 'Purchase request sent for review.');
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        return view('pages.admin.purchase-requests.show', ['purchaseRequest' => $purchaseRequest->load(['items.product', 'requester', 'reviewer'])]);
    }

    public function decide(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->procurement->reviewRequest($purchaseRequest, $request->user(), $this->isApproval($request));

        return back()->with('success', 'Decision saved.');
    }
}
