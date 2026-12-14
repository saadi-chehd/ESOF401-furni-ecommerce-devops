<?php

namespace App\Services;

use Illuminate\Foundation\Application;

class MetricsService
{
    private const ALLOWED_METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'];

    private const ALLOWED_FAILURE_REASONS = ['insufficient_stock', 'validation_error', 'server_error'];

    /**
     * Record HTTP request metrics using strictly bounded labels.
     */
    public function recordHttpRequest(string $method, string $route, int $status, float $durationSeconds): void
    {
        $normMethod = $this->normalizeMethod($method);
        $normRoute = $this->normalizeRoute($route);
        $normStatus = (string) max(100, min(599, $status));
        $statusClass = intdiv((int) $normStatus, 100).'xx';
        $duration = max(0.0, $durationSeconds);

        $this->mutateState(function (array $state) use ($normMethod, $normRoute, $normStatus, $statusClass, $duration): array {
            $reqKey = "{$normMethod}|{$normRoute}|{$normStatus}|{$statusClass}";
            $state['http_requests_total'][$reqKey] = ($state['http_requests_total'][$reqKey] ?? 0) + 1;

            $statusCode = (int) $normStatus;
            if ($statusCode >= 400) {
                $errorType = $statusCode >= 500 ? 'server_error' : 'client_error';
                $errKey = "{$normMethod}|{$normRoute}|{$normStatus}|{$errorType}";
                $state['http_request_errors_total'][$errKey] = ($state['http_request_errors_total'][$errKey] ?? 0) + 1;
            }

            $histKey = "{$normMethod}|{$normRoute}";
            if (! isset($state['http_request_duration_seconds'][$histKey])) {
                $state['http_request_duration_seconds'][$histKey] = [
                    'buckets' => [],
                    'sum' => 0.0,
                    'count' => 0,
                ];
            }

            foreach ($this->buckets() as $bound) {
                $boundKey = $this->formatFloat($bound);
                if ($duration <= $bound) {
                    $state['http_request_duration_seconds'][$histKey]['buckets'][$boundKey] =
                        ($state['http_request_duration_seconds'][$histKey]['buckets'][$boundKey] ?? 0) + 1;
                } elseif (! isset($state['http_request_duration_seconds'][$histKey]['buckets'][$boundKey])) {
                    $state['http_request_duration_seconds'][$histKey]['buckets'][$boundKey] = 0;
                }
            }

            $state['http_request_duration_seconds'][$histKey]['sum'] += $duration;
            $state['http_request_duration_seconds'][$histKey]['count'] += 1;

            return $state;
        });
    }

    /**
     * Increment total created orders counter.
     */
    public function incrementOrdersCreated(): void
    {
        $this->mutateState(function (array $state): array {
            $state['app_orders_created_total'] = ($state['app_orders_created_total'] ?? 0) + 1;

            return $state;
        });
    }

    /**
     * Increment order failure counter using a bounded failure reason.
     */
    public function incrementOrderFailure(string $reason): void
    {
        $boundedReason = in_array($reason, self::ALLOWED_FAILURE_REASONS, true) ? $reason : 'other';

        $this->mutateState(function (array $state) use ($boundedReason): array {
            $state['app_order_failures_total'][$boundedReason] =
                ($state['app_order_failures_total'][$boundedReason] ?? 0) + 1;

            return $state;
        });
    }

    /**
     * Render all metrics in Prometheus text exposition format (0.0.4).
     */
    public function renderPrometheus(): string
    {
        $state = $this->readState();
        $lines = [];

        $lines[] = '# HELP app_up Whether the Laravel application is running.';
        $lines[] = '# TYPE app_up gauge';
        $lines[] = 'app_up 1';

        $appName = $this->escapeLabel((string) config('metrics.app_name', 'furni-ecommerce'));
        $phpVersion = $this->escapeLabel(PHP_VERSION);
        $laravelVersion = $this->escapeLabel(Application::VERSION);
        $lines[] = '# HELP app_info Application runtime metadata.';
        $lines[] = '# TYPE app_info gauge';
        $lines[] = "app_info{app=\"{$appName}\",php_version=\"{$phpVersion}\",laravel_version=\"{$laravelVersion}\"} 1";

        $lines[] = '# HELP http_requests_total Total number of HTTP requests handled by the application.';
        $lines[] = '# TYPE http_requests_total counter';
        foreach ($state['http_requests_total'] as $key => $count) {
            [$method, $route, $status, $statusClass] = explode('|', $key);
            $lines[] = sprintf(
                'http_requests_total{method="%s",route="%s",status="%s",status_class="%s"} %d',
                $this->escapeLabel($method),
                $this->escapeLabel($route),
                $this->escapeLabel($status),
                $this->escapeLabel($statusClass),
                (int) $count
            );
        }

        $lines[] = '# HELP http_request_errors_total Total number of HTTP 4xx and 5xx responses.';
        $lines[] = '# TYPE http_request_errors_total counter';
        foreach ($state['http_request_errors_total'] as $key => $count) {
            [$method, $route, $status, $errorType] = explode('|', $key);
            $lines[] = sprintf(
                'http_request_errors_total{method="%s",route="%s",status="%s",error_type="%s"} %d',
                $this->escapeLabel($method),
                $this->escapeLabel($route),
                $this->escapeLabel($status),
                $this->escapeLabel($errorType),
                (int) $count
            );
        }

        $lines[] = '# HELP http_request_duration_seconds HTTP request latency in seconds.';
        $lines[] = '# TYPE http_request_duration_seconds histogram';
        foreach ($state['http_request_duration_seconds'] as $key => $hist) {
            [$method, $route] = explode('|', $key);
            $m = $this->escapeLabel($method);
            $r = $this->escapeLabel($route);

            foreach ($this->buckets() as $bound) {
                $boundKey = $this->formatFloat($bound);
                $bucketCount = (int) ($hist['buckets'][$boundKey] ?? 0);
                $lines[] = "http_request_duration_seconds_bucket{method=\"{$m}\",route=\"{$r}\",le=\"{$boundKey}\"} {$bucketCount}";
            }

            $totalCount = (int) ($hist['count'] ?? 0);
            $totalSum = (float) ($hist['sum'] ?? 0.0);
            $lines[] = "http_request_duration_seconds_bucket{method=\"{$m}\",route=\"{$r}\",le=\"+Inf\"} {$totalCount}";
            $lines[] = sprintf('http_request_duration_seconds_sum{method="%s",route="%s"} %.6F', $m, $r, $totalSum);
            $lines[] = "http_request_duration_seconds_count{method=\"{$m}\",route=\"{$r}\"} {$totalCount}";
        }

        $lines[] = '# HELP app_orders_created_total Total number of orders successfully created.';
        $lines[] = '# TYPE app_orders_created_total counter';
        $lines[] = 'app_orders_created_total '.(int) ($state['app_orders_created_total'] ?? 0);

        $lines[] = '# HELP app_order_failures_total Total number of failed order creation attempts.';
        $lines[] = '# TYPE app_order_failures_total counter';
        foreach ($state['app_order_failures_total'] as $reason => $count) {
            $lines[] = sprintf(
                'app_order_failures_total{reason="%s"} %d',
                $this->escapeLabel($reason),
                (int) $count
            );
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Reset stored metrics (intended for automated tests).
     */
    public function reset(): void
    {
        $path = $this->storagePath();
        if (file_exists($path)) {
            @unlink($path);
        }
    }

    private function normalizeMethod(string $method): string
    {
        $upper = strtoupper(trim($method));

        return in_array($upper, self::ALLOWED_METHODS, true) ? $upper : 'OTHER';
    }

    private function normalizeRoute(string $route): string
    {
        $clean = trim($route);
        if ($clean === '' || $clean === 'unmatched') {
            return 'unmatched';
        }

        $clean = '/'.ltrim($clean, '/');
        if ($clean === '//') {
            $clean = '/';
        }

        // Guard against unbounded dynamic paths leaking into labels.
        if (! str_contains($clean, '{') && preg_match('#/\d+($|/)#', $clean) === 1) {
            return 'unmatched';
        }

        return substr($clean, 0, 120);
    }

    /**
     * @return list<float>
     */
    private function buckets(): array
    {
        return config('metrics.buckets', [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0]);
    }

    private function formatFloat(float $value): string
    {
        return rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
    }

    private function escapeLabel(string $value): string
    {
        return str_replace(['\\', '"', "\n"], ['\\\\', '\\"', '\\n'], $value);
    }

    private function storagePath(): string
    {
        return (string) config('metrics.storage_path', storage_path('framework/metrics/prometheus.json'));
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultState(): array
    {
        return [
            'http_requests_total' => [],
            'http_request_errors_total' => [],
            'http_request_duration_seconds' => [],
            'app_orders_created_total' => 0,
            'app_order_failures_total' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function readState(): array
    {
        $path = $this->storagePath();
        if (! file_exists($path)) {
            return $this->defaultState();
        }

        $fp = @fopen($path, 'rb');
        if ($fp === false) {
            return $this->defaultState();
        }

        try {
            flock($fp, LOCK_SH);
            $contents = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        $decoded = is_string($contents) && $contents !== '' ? json_decode($contents, true) : null;

        return is_array($decoded) ? array_replace($this->defaultState(), $decoded) : $this->defaultState();
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $callback
     */
    private function mutateState(callable $callback): void
    {
        $path = $this->storagePath();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $fp = @fopen($path, 'c+b');
        if ($fp === false) {
            return;
        }

        try {
            if (! flock($fp, LOCK_EX)) {
                return;
            }

            rewind($fp);
            $contents = stream_get_contents($fp);
            $decoded = is_string($contents) && $contents !== '' ? json_decode($contents, true) : null;
            $state = is_array($decoded) ? array_replace($this->defaultState(), $decoded) : $this->defaultState();

            $updated = $callback($state);

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) json_encode($updated));
            fflush($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }
    }
}
