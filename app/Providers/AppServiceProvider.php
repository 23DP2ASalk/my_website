<?php

namespace App\Providers;

use Illuminate\Validation\Rules\Password;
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
        Password::defaults(fn () => Password::min(10)
            ->max(128)
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->rules(['regex:/[\p{P}\p{S}]/u']));
    }
}
