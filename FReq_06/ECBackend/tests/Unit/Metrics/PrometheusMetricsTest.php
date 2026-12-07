<?php

namespace Tests\Unit\Metrics;

use App\Support\Metrics\PrometheusMetrics;
use App\Support\Metrics\Stores\MemoryMetricStore;
use Tests\TestCase;

class PrometheusMetricsTest extends TestCase
{
    private PrometheusMetrics $metrics;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.instance' => 'app2']);

        $this->metrics = new PrometheusMetrics(new MemoryMetricStore);
    }

    public function test_an_empty_registry_still_renders_the_headers(): void
    {
        $output = $this->metrics->render();

        $this->assertStringContainsString('# TYPE ecommerce_http_requests_total counter', $output);
        $this->assertStringContainsString('# TYPE ecommerce_http_server_errors_total counter', $output);
        $this->assertStringContainsString('# TYPE ecommerce_http_request_duration_seconds histogram', $output);
        $this->assertStringNotContainsString('{instance=', $output);
    }

    public function test_requests_are_counted_per_instance_route_method_and_status(): void
    {
        $this->metrics->observeRequest('GET', 'v6.async.products.index', 200, 0.01);
        $this->metrics->observeRequest('GET', 'v6.async.products.index', 200, 0.02);
        $this->metrics->observeRequest('GET', 'v6.async.products.index', 404, 0.01);

        $output = $this->metrics->render();

        $this->assertStringContainsString('ecommerce_http_requests_total{instance="app2",method="GET",route="v6.async.products.index",status="200"} 2', $output);
        $this->assertStringContainsString('ecommerce_http_requests_total{instance="app2",method="GET",route="v6.async.products.index",status="404"} 1', $output);
    }

    public function test_only_5xx_responses_reach_the_error_counter(): void
    {
        $this->metrics->observeRequest('GET', 'r', 200, 0.01);
        $this->metrics->observeRequest('GET', 'r', 422, 0.01);
        $this->metrics->observeRequest('GET', 'r', 500, 0.01);
        $this->metrics->observeRequest('GET', 'r', 503, 0.01);

        $output = $this->metrics->render();

        $this->assertStringContainsString('ecommerce_http_server_errors_total{instance="app2",method="GET",route="r"} 2', $output);
    }

    public function test_the_histogram_buckets_are_cumulative(): void
    {
        $this->metrics->observeRequest('GET', 'r', 200, 0.004);
        $this->metrics->observeRequest('GET', 'r', 200, 0.2);
        $this->metrics->observeRequest('GET', 'r', 200, 12.0);

        $output = $this->metrics->render();
        $labels = 'instance="app2",method="GET",route="r"';

        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_bucket{{$labels},le=\"0.005\"} 1", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_bucket{{$labels},le=\"0.1\"} 1", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_bucket{{$labels},le=\"0.25\"} 2", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_bucket{{$labels},le=\"10\"} 2", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_bucket{{$labels},le=\"+Inf\"} 3", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_count{{$labels}} 3", $output);
        $this->assertStringContainsString("ecommerce_http_request_duration_seconds_sum{{$labels}} 12.204", $output);
    }

    public function test_label_values_are_escaped(): void
    {
        $this->metrics->observeRequest('GET', "a\"b\\c\nd", 200, 0.01);

        $this->assertStringContainsString('route="a\"b\\\\c\nd"', $this->metrics->render());
    }

    public function test_two_stores_never_share_numbers(): void
    {
        $other = new PrometheusMetrics(new MemoryMetricStore);

        $this->metrics->observeRequest('GET', 'r', 200, 0.01);

        $this->assertStringNotContainsString('{instance=', $other->render());
    }
}
