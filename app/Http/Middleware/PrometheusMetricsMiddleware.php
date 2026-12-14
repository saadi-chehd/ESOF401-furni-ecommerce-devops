<?php

namespace App\Http\Middleware;

use App\Services\MetricsService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class PrometheusMetricsMiddleware
{
    public function __construct(
        private readonly MetricsService $metrics
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('metrics')) {
            return $next($request);
        }

        $start = microtime(true);
        $status = 500;

        try {
            $response = $next($request);
            $status = $response->getStatusCode();

            return $response;
        } catch (Throwable $e) {
            $status = $this->resolveExceptionStatus($e);
            throw $e;
        } finally {
            $duration = microtime(true) - $start;
            $routeUri = $request->route()?->uri();
            $routeLabel = $routeUri !== null ? ($routeUri === '/' ? '/' : '/'.ltrim($routeUri, '/')) : 'unmatched';

            try {
                $this->metrics->recordHttpRequest(
                    $request->method(),
                    $routeLabel,
                    $status,
                    $duration
                );
            } catch (Throwable $metricsError) {
                Log::warning('metrics.record_failed', [
                    'exception' => $metricsError::class,
                ]);
            }
        }
    }

    private function resolveExceptionStatus(Throwable $e): int
    {
        return match (true) {
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            $e instanceof ValidationException => 422,
            $e instanceof ModelNotFoundException => 404,
            $e instanceof AuthenticationException => 401,
            $e instanceof AuthorizationException => 403,
            default => 500,
        };
    }
}
