<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        if (
            app()->environment('production')
            && (str_starts_with((string) config('app.url'), 'https://') || request()->header('x-forwarded-proto') === 'https')
        ) {
            URL::forceScheme('https');
        }
    }
}
