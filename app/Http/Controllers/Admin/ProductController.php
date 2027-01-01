<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product\Brand;
use App\Models\Product\Product;
use App\Models\Product\ProductCategory;
use App\Services\Admin\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('pages.admin.products.index', [
            'products' => Product::withAvailability()->with('category')->search($filters['search'] ?? null)->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Product(['unit_of_measure' => 'piece', 'is_active' => true, 'is_featured' => false, 'track_expiration' => false, 'is_basic_good' => false, 'minimum_stock' => 0]));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated());

        return redirect()->route('admin.products.index')->with('success', "{$product->name} was added. Request an adjustment to enter its opening stock.");
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated());

        return redirect()->route('admin.products.index')->with('success', "{$product->name} was updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->archive($product);

        return redirect()->route('admin.products.index')->with('success', "{$product->name} was archived.");
    }

    private function form(Product $product): View
    {
        return view('pages.admin.products.form', [
            'product' => $product->exists ? $product->load('images') : $product,
            'categories' => ProductCategory::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
