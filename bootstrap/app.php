<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->name('public.')->group(base_path('routes/public.php'));
            Route::middleware('web')->group(base_path('routes/auth.php'));

            // Super Admin also enters the Admin and IT areas.
            foreach ([
                'super-admin' => 'super_admin',
                'admin' => 'admin,super_admin',
                'it' => 'IT,super_admin',
                'cashier' => 'cashier',
                'customer' => 'customer',
            ] as $area => $roles) {
                Route::middleware(['web', 'auth', "role:{$roles}"])
                    ->prefix($area)
                    ->name("{$area}.")
                    ->group(base_path("routes/{$area}.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureUserHasRole::class]);
        $middleware->authenticateSessions();
        $middleware->web(append: [EnsureAccountIsActive::class]);
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->roletype->dashboardRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
