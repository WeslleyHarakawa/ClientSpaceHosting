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
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        $middleware->authenticateSessions(); // a new password ends the other sessions, "remember me" included
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class, 'servers.lock' => \App\Http\Middleware\LockExtraServers::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
