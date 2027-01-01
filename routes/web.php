<?php

use App\Http\Controllers\Shared\NotificationController;
use App\Http\Controllers\Shared\SupportTicketController;
use Illuminate\Support\Facades\Route;

/*
| Pages shared by every signed-in role. Role areas are in their own files,
| registered with prefix, name and middleware in bootstrap/app.php.
*/
Route::middleware('auth')->group(function () {
    Route::controller(SupportTicketController::class)->prefix('support')->name('support.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
        Route::get('/{ticket}', 'show')->name('show');
        Route::post('/{ticket}/comments', 'comment')->middleware('throttle:20,1')->name('comment');
    });

    Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/read', 'readAll')->name('read-all');
        Route::get('/{id}', 'open')->whereUuid('id')->name('open');
    });
});
