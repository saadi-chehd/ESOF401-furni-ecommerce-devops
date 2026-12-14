<?php

return [
    'storage_path' => env('METRICS_STORAGE_PATH', storage_path('framework/metrics/prometheus.json')),
    'app_name' => env('METRICS_APP_NAME', 'furni-ecommerce'),
    'buckets' => [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0],
];
