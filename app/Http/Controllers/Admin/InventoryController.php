<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory\InventoryBatch;
use App\Models\Inventory\InventoryMovement;
use App\Models\Product\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'low' => ['nullable', 'boolean']]);

        return view('pages.admin.inventory.index', [
            'products' => Product::withAvailability()
                ->search($filters['search'] ?? null)
                ->when($filters['low'] ?? false, fn ($query) => $query->lowStock())
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'expiringBatches' => InventoryBatch::with('product')->where('quantity_remaining', '>', 0)->whereDate('expires_at', '<=', today()->addDays(30))->orderBy('expires_at')->orderBy('id')->limit(30)->get(),
            'movements' => InventoryMovement::with(['product', 'performer'])->latest('occurred_at')->latest('id')->limit(10)->get(),
        ]);
    }
}
