<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PurchaseOrderRequest;
use App\Http\Requests\Admin\ReceiveGoodsRequest;
use App\Models\Procurement\PurchaseOrder;
use App\Models\Procurement\PurchaseRequest;
use App\Models\Product\Product;
use App\Models\Supplier\Supplier;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private ProcurementService $procurement) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('pages.admin.purchase-orders.index', [
            'orders' => PurchaseOrder::with('supplier')
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($q) => $q->whereLike('po_number', "%{$search}%")->orWhereRelation('supplier', 'name', 'like', "%{$search}%")))
                ->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $source = $request->filled('request') ? PurchaseRequest::with('items')->where('status', 'approved')->findOrFail($request->integer('request')) : null;

        return view('pages.admin.purchase-orders.create', [
            'source' => $source,
            'suppliers' => Supplier::where('status', 'active')->orderBy('name')->pluck('name', 'id'),
            'products' => Product::options(),
            'lines' => $source?->items->map(fn ($item) => ['product_id' => $item->product_id, 'quantity' => $item->requested_quantity, 'unit_cost' => $item->estimated_unit_cost])->all() ?? [],
        ]);
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        return redirect()->route('admin.purchase-orders.show', $this->procurement->createOrder($request->user(), $request->validated()))->with('success', 'Purchase order sent for approval.');
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        return view('pages.admin.purchase-orders.show', ['order' => $purchaseOrder->load(['items.product', 'supplier', 'creator', 'approver', 'receipts.receiver'])]);
    }

    public function decide(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->procurement->decideOrder($purchaseOrder, $request->user(), $this->isApproval($request));

        return back()->with('success', 'Decision saved.');
    }

    public function close(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->procurement->closeOrder($purchaseOrder);

        return back()->with('success', 'Purchase order closed.');
    }

    public function receive(ReceiveGoodsRequest $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $receipt = $this->procurement->receive($purchaseOrder, $request->user(), $request->validated());

        return redirect()->route('admin.goods-receipts.show', $receipt)->with('success', 'Goods received and stock updated.');
    }
}
