<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;
use Illuminate\Http\Request;

class FortifyServiceProvider extends ServiceProvider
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
        // Custom login view
        Fortify::loginView(fn () => view('auth.login'));

        // Redirect after login
        Fortify::redirects('login', function () {
            $user = auth()->user();

            if ($user && $user->role === 'super_admin') {
                return route('dashboard');
            }

            // All other users (guests, admins, etc.)
            return route('welcome');
        });
    }
}
