<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Laravel auto-resolves concrete classes; these bindings are explicit
        // for documentation and future-proofing (e.g. swapping for an interface).
        $this->app->bind(\App\Repositories\CategoryRepository::class);
        $this->app->bind(\App\Repositories\ProductRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep API responses wrapped in `data` envelope per spec.
        JsonResource::wrap('data');
    }
}
