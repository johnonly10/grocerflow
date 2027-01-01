<?php

use App\Http\Controllers\Shared\ReportController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\PermissionController;
use App\Http\Controllers\SuperAdmin\SettingController;
use App\Http\Controllers\SuperAdmin\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/reports', ReportController::class)->can('view-sales-reports')->name('reports.index');
Route::get('/audit-logs', AuditLogController::class)->can('view-audit-logs')->name('audit-logs.index');
Route::get('/users', [UserController::class, 'index'])->can('view-users')->name('users.index');

// Changing accounts or permissions needs a recently confirmed password.
Route::middleware('password.confirm')->group(function () {
    Route::get('/users/create', [UserController::class, 'create'])->can('create-users')->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->can('create-users')->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->can('update-users')->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->can('update-users')->name('users.update');
    Route::get('/settings', [SettingController::class, 'edit'])->can('manage-system-settings')->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->can('manage-system-settings')->name('settings.update');
    Route::get('/permissions', [PermissionController::class, 'edit'])->can('manage-permissions')->name('permissions.edit');
    Route::put('/permissions', [PermissionController::class, 'update'])->can('manage-permissions')->name('permissions.update');
});
