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
    ->withMiddleware(function (Middleware $middleware) {
        // Hosts such as Railway put a proxy in front of the app; trusting it gives Laravel the visitor's
        // real IP (login lockout, audit log) and the original https scheme.
        $middleware->trustProxies(at: '*');
        $middleware->web(prepend: [\App\Http\Middleware\ForceHttps::class, \App\Http\Middleware\RejectUnexpectedArrays::class]);
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class]);

        $middleware->alias([
            'session.readonly' => \App\Http\Middleware\ReadOnlySession::class,
            'admin'     => \App\Http\Middleware\AdminMiddleware::class,
            'collector' => \App\Http\Middleware\CollectorMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Emails ERROR_ALERT_EMAIL about unexpected errors; the error is still logged as usual.
        $exceptions->report(fn (\Throwable $e) => \App\Support\ErrorAlert::send($e));

        // Logging out with an expired session fails the CSRF check; the user is signed out anyway.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->routeIs('logout')) {
                return redirect()->route('login');
            }
        });
    })->create();