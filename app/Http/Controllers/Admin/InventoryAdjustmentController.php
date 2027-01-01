<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustmentRequest;
use App\Models\Inventory\InventoryAdjustment;
use App\Models\Product\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryAdjustmentController extends Controller
{
    public function __construct(private InventoryService $inventory) {}

    public function index(): View
    {
        return view('pages.admin.inventory.adjustments', [
            'adjustments' => InventoryAdjustment::with(['product', 'requester'])
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20),
            'products' => Product::options(),
        ]);
    }

    public function store(AdjustmentRequest $request): RedirectResponse
    {
        $this->inventory->requestAdjustment($request->user(), $request->validated());

        return redirect()->route('admin.inventory.adjustments.index')->with('success', 'Adjustment requested. Stock changes once it is approved.');
    }

    public function decide(Request $request, InventoryAdjustment $adjustment): RedirectResponse
    {
        $approve = $this->isApproval($request);
        $this->inventory->decideAdjustment($adjustment, $request->user(), $approve);

        return redirect()->route('admin.inventory.adjustments.index')->with('success', $approve ? 'Adjustment approved and stock updated.' : 'Adjustment rejected.');
    }
}
