<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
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
        Paginator::useBootstrapFive();

        Blade::if('canRead', fn (string $module): bool => (bool) auth()->user()?->canRead($module));
        Blade::if('canWrite', fn (string $module): bool => (bool) auth()->user()?->canWrite($module));
    }
}
