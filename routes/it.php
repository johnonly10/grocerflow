<?php

use App\Http\Controllers\IT\BackupController;
use App\Http\Controllers\IT\DashboardController;
use App\Http\Controllers\IT\MaintenanceController;
use App\Http\Controllers\IT\MonitoringController;
use App\Http\Controllers\IT\SecurityEventController;
use App\Http\Controllers\IT\SupportController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/monitoring', MonitoringController::class)->can('view-system-health')->name('monitoring.index');

Route::middleware('can:manage-support-tickets')->group(function () {
    Route::get('/support', [SupportController::class, 'index'])->name('support.index');
    Route::patch('/support/{ticket}', [SupportController::class, 'update'])->name('support.update');
});

Route::controller(MaintenanceController::class)->prefix('maintenance')->name('maintenance.')->middleware('can:manage-maintenance')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::patch('/{record}', 'complete')->name('complete');
});

// A backup holds every customer's data, so downloading one needs a recently confirmed password.
Route::controller(BackupController::class)->prefix('backups')->name('backups.')->middleware('can:manage-backups')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:3,1')->name('store');
    Route::get('/{backup}', 'download')->middleware('password.confirm')->name('download');
});

Route::get('/security', SecurityEventController::class)->can('view-security-events')->name('security.index');
