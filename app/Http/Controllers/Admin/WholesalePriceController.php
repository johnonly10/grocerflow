<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product\Product;
use App\Services\Admin\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Illuminate\View\View;

class WholesalePriceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('pages.admin.products.wholesale', [
            'products' => Product::search($filters['search'] ?? null)->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function update(Request $request, Product $product, ProductService $products): RedirectResponse
    {
        $data = $request->validate([
            'wholesale_price' => ['present', 'nullable', 'required_with:wholesale_min_quantity', 'numeric', 'decimal:0,2', 'min:0.01', 'lt:'.$product->selling_price],
            'wholesale_min_quantity' => ['present', 'nullable', 'required_with:wholesale_price', 'integer', 'between:2,10000'],
        ], [
            'required_with' => "{$product->name}: fill in both the wholesale price and the quantity, or clear both.",
            'wholesale_price.lt' => "{$product->name}: the wholesale price must be lower than the selling price of ".Number::currency((float) $product->selling_price).'.',
            'wholesale_min_quantity.between' => "{$product->name}: the quantity must be between 2 and 10,000.",
        ]);

        $products->update($product, $data);

        return back()->with('success', $data['wholesale_price'] === null ? "{$product->name} has no wholesale price now." : "The wholesale price of {$product->name} was saved.");
    }
}
