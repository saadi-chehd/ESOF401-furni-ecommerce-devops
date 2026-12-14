<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(MetricsService $metrics): Response
    {
        return response(
            $metrics->renderPrometheus(),
            200,
            ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']
        );
    }
}
