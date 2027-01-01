<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StockCountRequest;
use App\Models\Inventory\InventoryChecklist;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\Inventory\StockCountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockCountController extends Controller
{
    public function __construct(private StockCountService $counts) {}

    public function index(): View
    {
        return view('pages.admin.counts.index', ['counts' => InventoryChecklist::with('creator')->withCount('items')->latest('id')->paginate(20)]);
    }

    public function create(Request $request): View
    {
        $category = $request->integer('category') ?: null;

        return view('pages.admin.counts.create', [
            'categories' => ProductCategory::orderBy('name')->pluck('name', 'id'),
            'products' => Product::when($category, fn ($query) => $query->where('category_id', $category))->orderBy('name')->orderBy('id')->limit(500)->get(['id', 'name', 'sku', 'unit_of_measure']),
        ]);
    }

    public function store(StockCountRequest $request): RedirectResponse
    {
        return redirect()->route('admin.counts.show', $this->counts->submit($request->user(), $request->validated()))->with('success', 'Count sent for approval.');
    }

    public function show(InventoryChecklist $count): View
    {
        return view('pages.admin.counts.show', ['count' => $count->load(['items.product', 'creator'])]);
    }

    public function decide(Request $request, InventoryChecklist $count): RedirectResponse
    {
        $this->counts->decide($count, $request->user(), $this->isApproval($request));

        return back()->with('success', 'Decision saved.');
    }
}
