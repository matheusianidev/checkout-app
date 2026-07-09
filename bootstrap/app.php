<?php

use App\Http\Middleware\EnsureCheckoutApiClient;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'checkout.api.client' => EnsureCheckoutApiClient::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (MethodNotAllowedHttpException $exception, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Not Found'], 404);
            }

            return redirect()->route('checkout.demo');
        });

        $exceptions->render(function (NotFoundHttpException $exception, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Not Found'], 404);
            }

            return redirect()->route('checkout.demo');
        });

        $exceptions->render(function (TooManyRequestsHttpException $exception, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json(['message' => 'Too Many Requests'], 429);
        });
    })->create();
