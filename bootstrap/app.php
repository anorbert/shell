<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsClient;
use App\Http\Middleware\TrackVisitorActivity;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', TrackVisitorActivity::class);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'client' => EnsureUserIsClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Never expose SQL, connection details, or database internals to clients.
        // The exception is still reported through Laravel's normal logging pipeline.
        $exceptions->render(function (QueryException $exception, Request $request) {
            if ($request->user()?->role !== 'client') {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'We could not complete your request. Please try again.',
                ], 500);
            }

            return response()->view('errors.client-500', status: 500);
        });
    })->create();
