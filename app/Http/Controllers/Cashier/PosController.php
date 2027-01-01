<?php

namespace App\Http\Controllers\Cashier;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cashier\CheckoutRequest;
use App\Http\Requests\Cashier\DiscountRequest;
use App\Http\Resources\PosProductResource;
use App\Models\Product\Product;
use App\Services\Cashier\CheckoutService;
use App\Services\Cashier\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request, ShiftService $shifts): View|RedirectResponse
    {
        return $shifts->current($request->user())
            ? view('pages.cashier.pos', ['paymentMethods' => PaymentMethod::cases()])
            : redirect()->route('cashier.dashboard')->with('error', 'Open a shift first.');
    }

    public function products(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return PosProductResource::collection(
            Product::active()->withAvailability()->search($filters['search'] ?? null)->orderBy('name')->orderBy('id')->limit(24)->get()
        );
    }

    public function checkout(CheckoutRequest $request, CheckoutService $checkout): JsonResponse
    {
        $sale = $checkout->checkout($request->user(), $request->validated());

        return response()->json(['receipt_url' => route('cashier.transactions.show', $sale)], 201);
    }

    public function discount(DiscountRequest $request, CheckoutService $checkout): JsonResponse
    {
        return response()->json($checkout->quote($request->validated()));
    }
}
