<?php

use App\Http\Middleware\ApiAuthenticate;
use App\Http\Middleware\PrometheusMetricsMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware([])->group(base_path('routes/observability.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(PrometheusMetricsMiddleware::class);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'api.auth' => ApiAuthenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                Log::warning('api.resource.not_found', [
                    'method' => $request->method(),
                    'path' => $request->path(),
                ]);

                return response()->json(['message' => 'Resource not found.'], 404);
            }
        });
    })->create();
