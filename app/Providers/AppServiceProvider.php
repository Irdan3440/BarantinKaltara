<?php

namespace App\Providers;

use App\Models\Species;
use App\Observers\SpeciesObserver;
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
        Species::observe(SpeciesObserver::class);
    }
}
