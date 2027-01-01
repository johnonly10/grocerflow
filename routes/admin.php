<?php

use App\Http\Controllers\Admin\AuthorizationController;
use App\Http\Controllers\Admin\CatalogueController;
use App\Http\Controllers\Admin\ContactInquiryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GoodsReceiptController;
use App\Http\Controllers\Admin\IncidentController;
use App\Http\Controllers\Admin\InventoryAdjustmentController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\LoyaltySettingsController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\PurchaseRequestController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\StockCountController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\Admin\WholesalePriceController;
use App\Http\Controllers\Shared\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

// Products
Route::controller(ProductController::class)->prefix('products')->name('products.')->group(function () {
    Route::get('/', 'index')->can('view-products')->name('index');
    Route::get('/create', 'create')->can('create-products')->name('create');
    Route::post('/', 'store')->can('create-products')->name('store');
    Route::get('/{product}/edit', 'edit')->can('update-products')->name('edit');
    Route::put('/{product}', 'update')->can('update-products')->name('update');
    Route::delete('/{product}', 'destroy')->can('archive-products')->name('destroy');
});
Route::controller(WholesalePriceController::class)->prefix('products')->name('products.wholesale.')->middleware('can:manage-prices')->group(function () {
    Route::get('/wholesale', 'index')->name('index');
    Route::put('/{product}/wholesale', 'update')->name('update');
});
Route::controller(ProductImageController::class)->prefix('products/{product}/images')->name('products.images.')->middleware('can:update-products')->scopeBindings()->group(function () {
    Route::post('/', 'store')->name('store');
    Route::patch('/{image}', 'makePrimary')->name('primary');
    Route::delete('/{image}', 'destroy')->name('destroy');
});
Route::controller(CatalogueController::class)->prefix('catalogue/{type}')->name('catalogue.')->whereIn('type', ['categories', 'brands'])->middleware('can:update-products')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::put('/{id}', 'update')->whereNumber('id')->name('update');
});

// Inventory
Route::get('/inventory', InventoryController::class)->can('view-inventory')->name('inventory.index');
Route::controller(InventoryAdjustmentController::class)->prefix('inventory/adjustments')->name('inventory.adjustments.')->group(function () {
    Route::get('/', 'index')->can('view-inventory')->name('index');
    Route::post('/', 'store')->can('request-inventory-adjustment')->name('store');
    Route::patch('/{adjustment}', 'decide')->middleware(['can:approve-inventory-adjustment', 'password.confirm'])->name('decide');
});
Route::controller(IncidentController::class)->prefix('incidents')->name('incidents.')->group(function () {
    Route::get('/', 'index')->can('view-inventory')->name('index');
    Route::get('/create', 'create')->can('report-inventory-incident')->name('create');
    Route::post('/', 'store')->can('report-inventory-incident')->name('store');
    Route::get('/{incident}', 'show')->can('view-inventory')->name('show');
    Route::get('/{incident}/attachments/{attachment}', 'attachment')->can('view-inventory')->scopeBindings()->name('attachment');
    Route::patch('/{incident}/verify', 'verify')->can('verify-inventory-incident')->name('verify');
    Route::patch('/{incident}', 'decide')->middleware(['can:approve-inventory-adjustment', 'password.confirm'])->name('decide');
});
Route::controller(StockCountController::class)->prefix('counts')->name('counts.')->group(function () {
    Route::get('/', 'index')->can('view-inventory')->name('index');
    Route::get('/create', 'create')->can('record-inventory-count')->name('create');
    Route::post('/', 'store')->can('record-inventory-count')->name('store');
    Route::get('/{count}', 'show')->can('view-inventory')->name('show');
    Route::patch('/{count}', 'decide')->middleware(['can:approve-inventory-adjustment', 'password.confirm'])->name('decide');
});

// Purchasing
Route::controller(SupplierController::class)->prefix('suppliers')->name('suppliers.')->group(function () {
    Route::get('/', 'index')->can('view-suppliers')->name('index');
    Route::middleware('can:manage-suppliers')->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{supplier}/edit', 'edit')->name('edit');
        Route::put('/{supplier}', 'update')->name('update');
    });
});
Route::controller(PurchaseRequestController::class)->prefix('purchase-requests')->name('purchase-requests.')->group(function () {
    Route::get('/', 'index')->can('view-suppliers')->name('index');
    Route::get('/create', 'create')->can('create-purchase-request')->name('create');
    Route::post('/', 'store')->can('create-purchase-request')->name('store');
    Route::get('/{purchaseRequest}', 'show')->can('view-suppliers')->name('show');
    Route::patch('/{purchaseRequest}', 'decide')->can('review-purchase-request')->name('decide');
});
Route::controller(PurchaseOrderController::class)->prefix('purchase-orders')->name('purchase-orders.')->group(function () {
    Route::get('/', 'index')->can('view-suppliers')->name('index');
    Route::get('/create', 'create')->can('manage-purchase-orders')->name('create');
    Route::post('/', 'store')->can('manage-purchase-orders')->name('store');
    Route::get('/{purchaseOrder}', 'show')->can('view-suppliers')->name('show');
    Route::patch('/{purchaseOrder}', 'decide')->middleware(['can:approve-purchase-order', 'password.confirm'])->name('decide');
    Route::patch('/{purchaseOrder}/close', 'close')->can('manage-purchase-orders')->name('close');
    Route::post('/{purchaseOrder}/receipts', 'receive')->can('receive-goods')->name('receive');
});
Route::controller(GoodsReceiptController::class)->prefix('goods-receipts')->name('goods-receipts.')->group(function () {
    Route::get('/', 'index')->can('view-suppliers')->name('index');
    Route::get('/{goodsReceipt}', 'show')->can('view-suppliers')->name('show');
    Route::post('/{goodsReceipt}/returns', 'returnGoods')->can('manage-supplier-returns')->name('return');
});

// Sales and money
Route::get('/sales', [SaleController::class, 'index'])->can('view-sales-reports')->name('sales.index');
Route::get('/sales/special-discounts', [SaleController::class, 'specialDiscounts'])->can('view-sales-reports')->name('sales.special-discounts');
Route::get('/sales/{sale}', [SaleController::class, 'show'])->can('view-sales-reports')->name('sales.show');
Route::get('/reports', ReportController::class)->can('view-sales-reports')->name('reports.index');
Route::get('/authorizations', [AuthorizationController::class, 'index'])->name('authorizations.index');
Route::patch('/authorizations/{authorization}', [AuthorizationController::class, 'decide'])->middleware('password.confirm')->name('authorizations.decide');
Route::controller(ExpenseController::class)->prefix('expenses')->name('expenses.')->group(function () {
    Route::get('/', 'index')->can('manage-expenses')->name('index');
    Route::post('/', 'store')->can('manage-expenses')->name('store');
    Route::post('/categories', 'storeCategory')->can('manage-expenses')->name('categories.store');
    Route::patch('/{expense}', 'decide')->middleware(['can:approve-expense', 'password.confirm'])->name('decide');
});

// Members and vouchers
Route::get('/members', [MemberController::class, 'index'])->can('view-members')->name('members.index');
Route::get('/members/{member}', [MemberController::class, 'show'])->can('view-members')->name('members.show');
Route::post('/members/{member}/points', [MemberController::class, 'adjust'])->middleware(['can:adjust-loyalty-points', 'password.confirm'])->name('members.adjust');
Route::get('/loyalty', [LoyaltySettingsController::class, 'edit'])->can('manage-loyalty-rules')->name('loyalty.edit');
Route::put('/loyalty', [LoyaltySettingsController::class, 'update'])->can('manage-loyalty-rules')->name('loyalty.update');
Route::controller(VoucherController::class)->prefix('vouchers')->name('vouchers.')->group(function () {
    Route::get('/', 'index')->can('view-vouchers')->name('index');
    Route::middleware('can:manage-vouchers')->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{voucher}/edit', 'edit')->name('edit');
        Route::put('/{voucher}', 'update')->name('update');
    });
});

// Website
Route::controller(WebsiteController::class)->prefix('website')->name('website.')->middleware('can:manage-website-content')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/sections', 'sections')->name('sections');
    Route::prefix('{type}')->whereIn('type', ['banners', 'promotions'])->whereNumber('id')->group(function () {
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->name('edit');
        Route::put('/{id}', 'update')->name('update');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });
});
Route::get('/inquiries', [ContactInquiryController::class, 'index'])->can('view-contact-inquiries')->name('inquiries.index');
Route::patch('/inquiries/{inquiry}', [ContactInquiryController::class, 'resolve'])->can('manage-contact-inquiries')->name('inquiries.resolve');
