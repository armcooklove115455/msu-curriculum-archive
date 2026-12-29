<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define(
            'manage-google-drive',
            static fn (User $user): bool => $user->isItAdmin(),
        );

        Gate::define(
            'manage-users',
            static fn (User $user): bool => $user->isItAdmin(),
        );
    }
}
