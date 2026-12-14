<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [];
        $failed = [];

        $dbStart = microtime(true);
        try {
            DB::select('SELECT 1');
            $checks['database'] = [
                'status' => 'up',
                'latency_ms' => round((microtime(true) - $dbStart) * 1000, 2),
            ];
        } catch (Throwable $e) {
            $checks['database'] = ['status' => 'down'];
            $failed[] = 'database';
        }

        try {
            $probeKey = 'health_probe_check';
            Cache::put($probeKey, 'ok', 10);
            $cacheOk = Cache::get($probeKey) === 'ok';
            $checks['cache'] = ['status' => $cacheOk ? 'up' : 'down'];
            if (! $cacheOk) {
                $failed[] = 'cache';
            }
        } catch (Throwable $e) {
            $checks['cache'] = ['status' => 'down'];
            $failed[] = 'cache';
        }

        $storageWritable = is_writable(storage_path('logs')) && is_writable(storage_path('framework/cache'));
        $checks['storage'] = ['status' => $storageWritable ? 'up' : 'down'];
        if (! $storageWritable) {
            $failed[] = 'storage';
        }

        $healthy = $failed === [];

        if (! $healthy) {
            Log::error('health.check_failed', [
                'failed_checks' => $failed,
            ]);
        }

        return response()->json([
            'status' => $healthy ? 'ok' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }
}
