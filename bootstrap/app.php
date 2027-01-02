<?php

use App\Http\Middleware\EnsureEcosystemSessionValid;
use App\Http\Middleware\EnsureHubPermission;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'hub.permission' => EnsureHubPermission::class,
        ]);
        $middleware->append(SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: [
            'auth/backchannel-logout',
            'api/ecosystem/sync',
            'api/ecosystem/biotag/adoptions/sync',
        ]);
        $middleware->web(append: [
            EnsureEcosystemSessionValid::class,
            HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
