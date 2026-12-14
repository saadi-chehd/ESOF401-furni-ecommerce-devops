<?php

namespace Tests;

use App\Services\MetricsService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $testMetricsPath = sys_get_temp_dir().'/furni_metrics_test_'.getmypid().'.json';
        config()->set('metrics.storage_path', $testMetricsPath);
        app(MetricsService::class)->reset();
    }

    protected function tearDown(): void
    {
        app(MetricsService::class)->reset();

        parent::tearDown();
    }
}
