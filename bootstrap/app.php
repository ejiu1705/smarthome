<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\VerifyDeviceToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->alias([
            'device.token' => VerifyDeviceToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Add project-specific exception reporting here when needed.
    })->create();
