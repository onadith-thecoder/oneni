<?php

use Illuminate\Http\Request;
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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(
            prepend: [\App\Http\Middleware\ForceJsonResponse::class],
            append: [\App\Http\Middleware\SecurityHeaders::class],
        );

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'approved' => \App\Http\Middleware\EnsureApproved::class,
            'not.suspended' => \App\Http\Middleware\EnsureNotSuspended::class,
            'video.required' => \App\Http\Middleware\RequireVerificationVideo::class,
            'guardian.required' => \App\Http\Middleware\RequireGuardianConsent::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API errors are always JSON, so debug HTML pages never leak to API clients
        $exceptions->shouldRenderJsonWhen(fn (Request $request, \Throwable $e) =>
            $request->is('api/*') || $request->expectsJson());
    })->create();