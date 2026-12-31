<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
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
    });
});

Route::fallback(function () {
    return response()->json([
        'message' => 'Endpoint tidak ditemukan.',
    ], 404);
})->name('api.fallback');
