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
        RateLimiter::for('login', function (Request $request): Limit {
            $email = Str::transliterate(Str::lower($request->string('email')->toString()));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        Gate::define('manage-maintenances', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('complete-maintenances', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('manage-vendors', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('manage-categories', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('manage-departments', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('view-assets', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-assets', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('restore-assets', function (User $user): bool {
            return $user->role === Role::Admin;
        });

        Gate::define('view-announcements', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-announcements', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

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

        Gate::define('view-loan-items', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-loan-items', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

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

        Gate::define('view-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('create-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-feedbacks', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('view-fines', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-fines', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('pay-fines', function (User $user): bool {
            return in_array($user->role, [Role::Admin, Role::Petugas], true);
        });

        Gate::define('view-locations', function (User $user): bool {
            return in_array($user->role, [Role::Mahasiswa, Role::Petugas, Role::Admin], true);
        });

        Gate::define('manage-locations', function (User $user): bool {
            return $user->role === Role::Admin;
        });
    }
}
