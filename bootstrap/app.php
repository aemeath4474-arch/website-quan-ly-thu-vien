<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ApiTokenMiddleware;
use App\Http\Middleware\PermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => AdminMiddleware::class, 'api.token' => ApiTokenMiddleware::class, 'permission' => PermissionMiddleware::class]);
        $middleware->validateCsrfTokens(except: ['payments/momo/ipn', 'payments/vnpay/ipn', 'api/v1/shipping/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
