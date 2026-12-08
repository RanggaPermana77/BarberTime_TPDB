<?php

namespace App\Providers;

use App\Services\ShopContext;
use Illuminate\Auth\Notifications\ResetPassword;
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
        ResetPassword::createUrlUsing(
            function ($user, string $token): string {
                $baseUrl = rtrim(
                    (string) config('app.url'),
                    '/'
                );

                $query = http_build_query([
                    'token' => $token,
                    'email' => $user->getEmailForPasswordReset(),
                ]);

                return $baseUrl.'/kata-sandi-baru?'.$query;
            }
        );
    }
}