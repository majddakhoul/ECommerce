<?php

namespace Tests\Feature\V6;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\ApiTestCase;

class MetricsEndpointTest extends ApiTestCase
{
    public function test_metrics_answers_in_the_prometheus_text_format(): void
    {
        $response = $this->get('/metrics');

        $response->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('# TYPE ecommerce_http_requests_total counter', $response->getContent());
    }

    public function test_api_requests_are_counted_with_the_instance_label(): void
    {
        config(['app.instance' => 'app3']);

        $this->getJson('/api/v6/async/products');
        $this->getJson('/api/v6/async/products');

        $output = $this->get('/metrics')->getContent();

        $this->assertMatchesRegularExpression(
            '/ecommerce_http_requests_total\{instance="app3",method="GET",route="[^"]*products[^"]*",status="401"\} 2/',
            $output
        );
        $this->assertStringContainsString('ecommerce_http_request_duration_seconds_count{instance="app3"', $output);
    }

    public function test_the_metrics_endpoint_does_not_count_itself(): void
    {
        $this->get('/metrics');
        $this->get('/metrics');

        $this->assertStringNotContainsString('route="metrics"', $this->get('/metrics')->getContent());
    }

    public function test_a_server_error_reaches_the_error_counter(): void
    {
        config(['app.instance' => 'app1']);

        Route::middleware('api')->get('/api/boom', fn () => throw new RuntimeException('forced failure'));

        $this->getJson('/api/boom')->assertStatus(500);

        $output = $this->get('/metrics')->getContent();

        $this->assertMatchesRegularExpression('/ecommerce_http_server_errors_total\{instance="app1",method="GET",route="[^"]*boom[^"]*"\} 1/', $output);
        $this->assertMatchesRegularExpression('/ecommerce_http_requests_total\{instance="app1",method="GET",route="[^"]*boom[^"]*",status="500"\} 1/', $output);
    }
}
