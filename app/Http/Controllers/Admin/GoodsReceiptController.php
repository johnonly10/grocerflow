<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Procurement\GoodsReceipt;
use App\Models\Procurement\SupplierReturn;
use App\Services\Procurement\ProcurementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function index(): View
    {
        return view('pages.admin.goods-receipts.index', [
            'receipts' => GoodsReceipt::with(['purchaseOrder.supplier', 'receiver'])->latest('id')->paginate(20),
            'returns' => SupplierReturn::with(['supplier', 'processor'])->latest('id')->limit(20)->get(),
        ]);
    }

    public function show(GoodsReceipt $goodsReceipt): View
    {
        return view('pages.admin.goods-receipts.show', [
            'receipt' => $goodsReceipt->load(['purchaseOrder.supplier', 'receiver', 'items.orderItem.product', 'items.batch']),
            'returns' => SupplierReturn::with(['items.product', 'processor'])->where('goods_receipt_id', $goodsReceipt->id)->latest('id')->get(),
        ]);
    }

    public function returnGoods(Request $request, GoodsReceipt $goodsReceipt, ProcurementService $procurement): RedirectResponse
    {
        $procurement->returnToSupplier($goodsReceipt, $request->user(), $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['nullable', 'integer', 'between:0,1000000'],
        ]));

        return back()->with('success', 'Return recorded and stock reduced.');
    }
}
