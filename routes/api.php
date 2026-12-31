<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DepartmentController;
use App\Http\Controllers\Api\V1\FeedbackController;
use App\Http\Controllers\Api\V1\FineController;
use App\Http\Controllers\Api\V1\LoanController;
use App\Http\Controllers\Api\V1\LoanExtensionController;
use App\Http\Controllers\Api\V1\LoanItemController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\MaintenanceController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\VendorController;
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

        Route::middleware('can:manage-vendors')->group(function (): void {
            Route::apiResource('vendors', VendorController::class)
                ->names([
                    'index' => 'api.v1.vendors.index',
                    'store' => 'api.v1.vendors.store',
                    'show' => 'api.v1.vendors.show',
                    'update' => 'api.v1.vendors.update',
                    'destroy' => 'api.v1.vendors.destroy',
                ]);
        });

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

        Route::middleware('can:view-assets')->group(function (): void {
            Route::get('/assets', [AssetController::class, 'index'])
                ->name('api.v1.assets.index');

            Route::get('/assets/{asset}', [AssetController::class, 'show'])
                ->name('api.v1.assets.show');
        });

        Route::middleware('can:manage-assets')->group(function (): void {
            Route::apiResource('assets', AssetController::class)
                ->only(['store', 'update', 'destroy'])
                ->names([
                    'store' => 'api.v1.assets.store',
                    'update' => 'api.v1.assets.update',
                    'destroy' => 'api.v1.assets.destroy',
                ]);
        });

        Route::post('/assets/{id}/restore', [AssetController::class, 'restore'])
            ->middleware('can:restore-assets')
            ->name('api.v1.assets.restore');

        Route::middleware('can:view-announcements')->group(function (): void {
            Route::get('/announcements', [AnnouncementController::class, 'index'])
                ->name('api.v1.announcements.index');

            Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])
                ->name('api.v1.announcements.show');
        });

        Route::middleware('can:manage-announcements')->group(function (): void {
            Route::apiResource('announcements', AnnouncementController::class)
                ->only(['store', 'update', 'destroy'])
                ->names([
                    'store' => 'api.v1.announcements.store',
                    'update' => 'api.v1.announcements.update',
                    'destroy' => 'api.v1.announcements.destroy',
                ]);
        });

        Route::middleware('can:view-loans')->group(function (): void {
            Route::get('/loans', [LoanController::class, 'index'])
                ->name('api.v1.loans.index');

            Route::get('/loans/{loan}', [LoanController::class, 'show'])
                ->name('api.v1.loans.show');
        });

        Route::middleware('can:create-loans')->group(function (): void {
            Route::post('/loans', [LoanController::class, 'store'])
                ->name('api.v1.loans.store');
        });

        Route::middleware('can:manage-loans')->group(function (): void {
            Route::apiResource('loans', LoanController::class)
                ->only(['update', 'destroy'])
                ->names([
                    'update' => 'api.v1.loans.update',
                    'destroy' => 'api.v1.loans.destroy',
                ]);
        });

        Route::middleware('can:cancel-loans')->group(function (): void {
            Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])
                ->name('api.v1.loans.cancel');
        });

        Route::middleware('can:process-loans')->group(function (): void {
            Route::post('/loans/{loan}/approve', [LoanController::class, 'approve'])
                ->name('api.v1.loans.approve');

            Route::post('/loans/{loan}/reject', [LoanController::class, 'reject'])
                ->name('api.v1.loans.reject');

            Route::post('/loans/{loan}/handover', [LoanController::class, 'handover'])
                ->name('api.v1.loans.handover');

            Route::post('/loans/{loan}/return', [LoanController::class, 'return'])
                ->name('api.v1.loans.return');
        });

        Route::middleware('can:view-reports')->group(function (): void {
            Route::get('/reports/loans-summary', [ReportController::class, 'loansSummary'])
                ->name('api.v1.reports.loans-summary');
        });

        Route::middleware('can:view-loan-items')->group(function (): void {
            Route::get('/loan-items', [LoanItemController::class, 'index'])
                ->name('api.v1.loan-items.index');

            Route::get('/loan-items/{loan_item}', [LoanItemController::class, 'show'])
                ->name('api.v1.loan-items.show');
        });

        Route::middleware('can:manage-loan-items')->group(function (): void {
            Route::apiResource('loan-items', LoanItemController::class)
                ->only(['store', 'update', 'destroy'])
                ->names([
                    'store' => 'api.v1.loan-items.store',
                    'update' => 'api.v1.loan-items.update',
                    'destroy' => 'api.v1.loan-items.destroy',
                ]);
        });

        Route::middleware('can:view-loan-extensions')->group(function (): void {
            Route::get('/loan-extensions', [LoanExtensionController::class, 'index'])
                ->name('api.v1.loan-extensions.index');

            Route::get('/loan-extensions/{loan_extension}', [LoanExtensionController::class, 'show'])
                ->name('api.v1.loan-extensions.show');
        });

        Route::middleware('can:create-loan-extensions')->group(function (): void {
            Route::post('/loan-extensions', [LoanExtensionController::class, 'store'])
                ->name('api.v1.loan-extensions.store');
        });

        Route::middleware('can:manage-loan-extensions')->group(function (): void {
            Route::apiResource('loan-extensions', LoanExtensionController::class)
                ->only(['update', 'destroy'])
                ->names([
                    'update' => 'api.v1.loan-extensions.update',
                    'destroy' => 'api.v1.loan-extensions.destroy',
                ]);
        });

        Route::middleware('can:process-loan-extensions')->group(function (): void {
            Route::post('/loan-extensions/{loan_extension}/approve', [LoanExtensionController::class, 'approve'])
                ->name('api.v1.loan-extensions.approve');

            Route::post('/loan-extensions/{loan_extension}/reject', [LoanExtensionController::class, 'reject'])
                ->name('api.v1.loan-extensions.reject');
        });

        Route::middleware('can:view-feedbacks')->group(function (): void {
            Route::get('/feedbacks', [FeedbackController::class, 'index'])
                ->name('api.v1.feedbacks.index');

            Route::get('/feedbacks/{feedback}', [FeedbackController::class, 'show'])
                ->name('api.v1.feedbacks.show');
        });

        Route::middleware('can:create-feedbacks')->group(function (): void {
            Route::post('/feedbacks', [FeedbackController::class, 'store'])
                ->name('api.v1.feedbacks.store');
        });

        Route::middleware('can:manage-feedbacks')->group(function (): void {
            Route::apiResource('feedbacks', FeedbackController::class)
                ->only(['update', 'destroy'])
                ->names([
                    'update' => 'api.v1.feedbacks.update',
                    'destroy' => 'api.v1.feedbacks.destroy',
                ]);
        });

        Route::middleware('can:view-fines')->group(function (): void {
            Route::get('/fines', [FineController::class, 'index'])
                ->name('api.v1.fines.index');

            Route::get('/fines/{fine}', [FineController::class, 'show'])
                ->name('api.v1.fines.show');
        });

        Route::middleware('can:manage-fines')->group(function (): void {
            Route::apiResource('fines', FineController::class)
                ->only(['store', 'update', 'destroy'])
                ->names([
                    'store' => 'api.v1.fines.store',
                    'update' => 'api.v1.fines.update',
                    'destroy' => 'api.v1.fines.destroy',
                ]);
        });

        Route::middleware('can:pay-fines')->group(function (): void {
            Route::post('/fines/{fine}/pay', [FineController::class, 'pay'])
                ->name('api.v1.fines.pay');
        });

        Route::middleware('can:manage-maintenances')->group(function (): void {
            Route::apiResource('maintenances', MaintenanceController::class)
                ->names([
                    'index' => 'api.v1.maintenances.index',
                    'store' => 'api.v1.maintenances.store',
                    'show' => 'api.v1.maintenances.show',
                    'update' => 'api.v1.maintenances.update',
                    'destroy' => 'api.v1.maintenances.destroy',
                ]);
        });

        Route::middleware('can:complete-maintenances')->group(function (): void {
            Route::post('/maintenances/{maintenance}/complete', [MaintenanceController::class, 'complete'])
                ->name('api.v1.maintenances.complete');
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

Route::middleware(['auth:api', 'can:complete-maintenances'])->group(function (): void {
    Route::post('/maintenances/{maintenance}/complete', [MaintenanceController::class, 'complete'])
        ->name('api.maintenances.complete');
});

Route::middleware(['auth:api', 'can:pay-fines'])->group(function (): void {
    Route::post('/fines/{fine}/pay', [FineController::class, 'pay'])
        ->name('api.fines.pay');
});

Route::fallback(function () {
    return response()->json([
        'message' => 'Endpoint tidak ditemukan.',
    ], 404);
})->name('api.fallback');
