<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(User::class, UserPolicy::class);

        Gate::define('access-dashboard', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('access-transaksi', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin, UserRole::Staf));
        Gate::define('access-stok', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin, UserRole::Staf));
        Gate::define('access-karyawan', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('access-penggajian', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('access-piutang-utang', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('access-media-sosial', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('access-pembukuan', static fn (User $user): bool => $user->isAktif() && $user->hasRole(UserRole::Owner, UserRole::Admin));
        Gate::define('manage-users', static fn (User $user): bool => $user->isAktif() && $user->isOwner());
    }
}
