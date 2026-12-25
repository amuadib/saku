<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        $middleware->append([
            \App\Http\Middleware\BlockBadBots::class,
            \App\Http\Middleware\ContentSecurityPolicy::class,
            \App\Http\Middleware\AutoDeleteTagihan::class
        ]);
        $middleware->validateCsrfTokens(except: [
            'admin/login'
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
