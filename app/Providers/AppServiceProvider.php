<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        if (app()->environment('production') && empty(config('app.key'))) {
            throw new RuntimeException('APP_KEY is not configured for production.');
        }

        Model::preventLazyLoading(!app()->isProduction());
        Paginator::defaultView('components.pagination');

        if (
            app()->environment('production')
            && (str_starts_with((string) config('app.url'), 'https://') || request()->header('x-forwarded-proto') === 'https')
        ) {
            URL::forceScheme('https');
        }
    }
}
