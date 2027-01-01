<?php

use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\MembershipController;
use App\Http\Controllers\Customer\ProfileController;
use App\Http\Controllers\Customer\VoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

Route::middleware('can:view-own-loyalty')->group(function () {
    Route::get('/membership', MembershipController::class)->name('membership.index');
    Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
    Route::post('/vouchers/{voucher}', [VoucherController::class, 'claim'])->can('claim-vouchers')->name('vouchers.claim');
});
