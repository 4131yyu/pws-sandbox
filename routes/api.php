<?php

use App\Http\Controllers\Api\V1\AnnouncementController; // R8: announcements (Abiyyu)
use App\Http\Controllers\Api\V1\AssetController; // R2: assets (Abiyyu)
use App\Http\Controllers\Api\V1\AuthController; // FASE 0: CORE (Abiyyu)
use App\Http\Controllers\Api\V1\CategoryController; // R1: categories (Abiyyu)
use App\Http\Controllers\Api\V1\DepartmentController; // R7: departments (Abiyyu)
use App\Http\Controllers\Api\V1\FeedbackController; // R12: feedbacks (Haekal)
use App\Http\Controllers\Api\V1\FineController; // R10: fines (Irham)
use App\Http\Controllers\Api\V1\LoanController; // R3: loans (Irham)
use App\Http\Controllers\Api\V1\LoanExtensionController; // R9: loan-extensions (Irham)
use App\Http\Controllers\Api\V1\LoanItemController; // R4: loan-items (Irham)
use App\Http\Controllers\Api\V1\LocationController; // R5: locations (Haekal)
use App\Http\Controllers\Api\V1\MaintenanceController; // R6: maintenances (Haekal)
use App\Http\Controllers\Api\V1\ReportController; // R3: loans (Irham) - laporan
use App\Http\Controllers\Api\V1\VendorController; // R11: vendors (Haekal)
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // === START FASE 0: CORE (Abiyyu) ===
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('api.v1.auth.login');

    Route::post('/auth/refresh', [AuthController::class, 'refresh'])
        ->name('api.v1.auth.refresh');
    // === END FASE 0: CORE (Abiyyu) ===

    Route::middleware('auth:api')->group(function (): void {
        // === START FASE 0: CORE (Abiyyu) ===
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');

        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('api.v1.auth.me');
        // === END FASE 0: CORE (Abiyyu) ===

        // === START R11: vendors (Haekal) ===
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
        // === END R11: vendors (Haekal) ===

        // === START R1: categories (Abiyyu) ===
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
        // === END R1: categories (Abiyyu) ===

        // === START R7: departments (Abiyyu) ===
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
        // === END R7: departments (Abiyyu) ===

        // === START R2: assets (Abiyyu) ===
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
        // === END R2: assets (Abiyyu) ===

        // === START R8: announcements (Abiyyu) ===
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
        // === END R8: announcements (Abiyyu) ===

        // === START R3: loans (Irham) ===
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

        // R3 juga menambahkan laporan ringkasan peminjaman
        Route::middleware('can:view-reports')->group(function (): void {
            Route::get('/reports/loans-summary', [ReportController::class, 'loansSummary'])
                ->name('api.v1.reports.loans-summary');
        });
        // === END R3: loans (Irham) ===

        // === START R4: loan-items (Irham) ===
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
        // === END R4: loan-items (Irham) ===

        // === START R9: loan-extensions (Irham) ===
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
        // === END R9: loan-extensions (Irham) ===

        // === START R12: feedbacks (Haekal) ===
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
        // === END R12: feedbacks (Haekal) ===

        // === START R10: fines (Irham) ===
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
        // === END R10: fines (Irham) ===

        // === START R6: maintenances (Haekal) ===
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
        // === END R6: maintenances (Haekal) ===

        // === START R5: locations (Haekal) ===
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
        // === END R5: locations (Haekal) ===
    });
});

// === DUPLIKAT CONTOH SALAH - JANGAN DITIRU (di luar prefix v1) ===
Route::middleware(['auth:api', 'can:complete-maintenances'])->group(function (): void {
    Route::post('/maintenances/{maintenance}/complete', [MaintenanceController::class, 'complete'])
        ->name('api.maintenances.complete');
});

Route::middleware(['auth:api', 'can:pay-fines'])->group(function (): void {
    Route::post('/fines/{fine}/pay', [FineController::class, 'pay'])
        ->name('api.fines.pay');
});
// === END DUPLIKAT CONTOH SALAH ===

// === START FASE 0: CORE (Abiyyu) ===
Route::fallback(function () {
    return response()->json([
        'message' => 'Endpoint tidak ditemukan.',
    ], 404);
})->name('api.fallback');
// === END FASE 0: CORE (Abiyyu) ===
