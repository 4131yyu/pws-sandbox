<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\LocationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.auth.login');

    Route::post('/auth/refresh', [AuthController::class, 'refresh'])
        ->name('api.v1.auth.refresh');

    Route::middleware('auth:api')->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');

        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');

        Route::middleware('can:manage-categories')->group(function (): void {
            Route::apiResource('categories', CategoryController::class)
                ->names([
                    'index' => 'api.v1.categories.index',
                    'store' => 'api.v1.categories.store',
                    'show' => 'api.v1.categories.show',
                    'update' => 'api.v1.categories.update',
                    'destroy' => 'api.v1.categories.destroy',
                ]);
        });

        Route::middleware('can:manage-departments')->group(function (): void {
            Route::apiResource('departments', DepartmentController::class)
                ->names([
                    'index' => 'api.v1.departments.index',
                    'store' => 'api.v1.departments.store',
                    'show' => 'api.v1.departments.show',
                    'update' => 'api.v1.departments.update',
                    'destroy' => 'api.v1.departments.destroy',
                ]);
        });

        Route::middleware('can:view-locations')->group(function (): void {
            Route::get('/locations', [LocationController::class, 'index'])
                ->name('api.v1.locations.index');

            Route::get('/locations/{location}', [LocationController::class, 'show'])
                ->name('api.v1.locations.show');
        });

        Route::middleware('can:manage-locations')->group(function (): void {
            Route::apiResource('locations', LocationController::class)
                ->only(['store', 'update', 'destroy'])
                ->names([
                    'store' => 'api.v1.locations.store',
                    'update' => 'api.v1.locations.update',
                    'destroy' => 'api.v1.locations.destroy',
                ]);
        });
    });
});

Route::fallback(function () {
    return response()->json([
        'message' => 'Endpoint tidak ditemukan.',
    ], 404);
})->name('api.fallback');
