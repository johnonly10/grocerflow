<?php

use App\Http\Controllers\Cashier\DashboardController;
use App\Http\Controllers\Cashier\PosController;
use App\Http\Controllers\Cashier\SaleCorrectionController;
use App\Http\Controllers\Cashier\ShiftController;
use App\Http\Controllers\Cashier\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');

Route::middleware('can:manage-cashier-shift')->group(function () {
    Route::post('/shift', [ShiftController::class, 'open'])->name('shift.open');
    Route::patch('/shift', [ShiftController::class, 'close'])->name('shift.close');
});

Route::middleware('can:use-pos')->group(function () {
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/products', [PosController::class, 'products'])->name('pos.products');
    Route::post('/pos/discount', [PosController::class, 'discount'])->middleware('throttle:90,1')->name('pos.discount');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{sale}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transactions/{sale}/refund', [SaleCorrectionController::class, 'create'])->can('request-refund')->name('transactions.refund');
    Route::post('/transactions/{sale}/refund', [SaleCorrectionController::class, 'refund'])->can('request-refund')->name('transactions.refund.store');
    Route::post('/transactions/{sale}/void', [SaleCorrectionController::class, 'void'])->can('request-void')->name('transactions.void');
});
