<?php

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

        /*
        |--------------------------------------------------------------------------
        | Spatie Permission Middleware Aliases
        |--------------------------------------------------------------------------
        */

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | M-Pesa Callback CSRF Exemptions
        |--------------------------------------------------------------------------
        |
        | Safaricom sends server-to-server callback requests.
        | These requests do not contain the browser's CSRF token.
        |
        | Only the specific callback endpoints are exempted.
        |
        */

        $middleware->validateCsrfTokens(except: [
            'pos/sales/mpesa/stk/callback',
            'payments/c2b/validation',
            'payments/c2b/confirmation',
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
