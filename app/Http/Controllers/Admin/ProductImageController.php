<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product\Product;
use App\Models\Product\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductImageController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $product->images()->create([
            'path' => $request->file('image')->store('products', 'public'),
            'alt_text' => $product->name,
            'is_primary' => $product->images()->where('is_primary', true)->doesntExist(),
        ]);

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image added.');
    }

    public function makePrimary(Product $product, ProductImage $image): RedirectResponse
    {
        DB::transaction(function () use ($product, $image) {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Main image changed.');
    }

    public function destroy(Product $product, ProductImage $image): RedirectResponse
    {
        $image->delete();
        Storage::disk('public')->delete($image->path);

        if ($image->is_primary) {
            $product->images()->first()?->update(['is_primary' => true]);
        }

        return redirect()->route('admin.products.edit', $product)->with('success', 'Image removed.');
    }
}
