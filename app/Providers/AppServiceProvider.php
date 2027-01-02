<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // === START FASE 0: CORE (Abiyyu) ===
        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower($request->string('email')->toString()));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
        // === END FASE 0: CORE (Abiyyu) ===

        // === START R6: maintenances (Haekal) ===
        Gate::define('manage-maintenances', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('complete-maintenances', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R6: maintenances (Haekal) ===

        // === START R11: vendors (Haekal) ===
        Gate::define('manage-vendors', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R11: vendors (Haekal) ===

        // === START R1: categories (Abiyyu) ===
        Gate::define('manage-categories', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R1: categories (Abiyyu) ===

        // === START R7: departments (Abiyyu) ===
        Gate::define('manage-departments', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R7: departments (Abiyyu) ===

        // === START R2: assets (Abiyyu) ===
        Gate::define('view-assets', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-assets', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('restore-assets', function (User $user): bool {
            return $user->role === Role::Admin;
        });
        // === END R2: assets (Abiyyu) ===

        // === START R8: announcements (Abiyyu) ===
        Gate::define('view-announcements', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-announcements', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R8: announcements (Abiyyu) ===

        // === START R3: loans (Irham) ===
        Gate::define('view-loans', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('create-loans', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-loans', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('cancel-loans', function (User $user): bool {
            return $user->role === Role::Mahasiswa;
        });

        Gate::define('process-loans', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('view-reports', function (User $user): bool {
            return $user->role === Role::Admin;
        });
        // === END R3: loans (Irham) ===

        // === START R4: loan-items (Irham) ===
        Gate::define('view-loan-items', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-loan-items', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R4: loan-items (Irham) ===

        // === START R9: loan-extensions (Irham) ===
        Gate::define('view-loan-extensions', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('create-loan-extensions', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-loan-extensions', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('process-loan-extensions', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R9: loan-extensions (Irham) ===

        // === START R12: feedbacks (Haekal) ===
        Gate::define('view-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('create-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R12: feedbacks (Haekal) ===

        // === START R10: fines (Irham) ===
        Gate::define('view-fines', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-fines', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('pay-fines', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });
        // === END R10: fines (Irham) ===

        // === START R5: locations (Haekal) ===
        Gate::define('view-locations', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-locations', function (User $user): bool {
            return $user->role === Role::Admin;
        });
        // === END R5: locations (Haekal) ===
    }
}
