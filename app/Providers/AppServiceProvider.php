<?php

namespace App\Providers;

use App\Services\ShopContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(
            ShopContext::class,
            fn () => new ShopContext()
        );
    }

    public function boot(): void
    {
        //
    }
}