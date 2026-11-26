<?php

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
        $middleware->append(\App\Http\Middleware\RedactSensitiveData::class);

        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'api.guard' => \App\Http\Middleware\ApiGuardMiddleware::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, $request) {
            $seconds = $e->getHeaders()['Retry-After'] ?? 60;
            $message = "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 429);
            }

            return back()->with('error', $message);
        });
    })->create();
