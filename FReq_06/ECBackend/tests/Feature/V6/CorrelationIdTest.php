<?php

namespace Tests\Feature\V6;

use App\Support\Correlation\CorrelationContext;
use Tests\ApiTestCase;

class CorrelationIdTest extends ApiTestCase
{
    public function test_a_request_without_an_id_receives_a_generated_one(): void
    {
        $response = $this->getJson('/api/v6/async/products');

        $id = $response->headers->get('X-Correlation-Id');

        $this->assertNotEmpty($id);
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{26}$/', $id);
    }

    public function test_an_incoming_id_is_kept_and_echoed(): void
    {
        $this->getJson('/api/v6/async/products', ['X-Correlation-Id' => 'abc-123-def-456'])
            ->assertHeader('X-Correlation-Id', 'abc-123-def-456');
    }

    public function test_an_unsafe_incoming_id_is_replaced(): void
    {
        foreach (['short', str_repeat('a', 65), 'has space in it', "quote\"inside-id", 'new{line}-id-123'] as $unsafe) {
            $id = $this->getJson('/api/v6/async/products', ['X-Correlation-Id' => $unsafe])
                ->headers->get('X-Correlation-Id');

            $this->assertNotSame($unsafe, $id);
            $this->assertMatchesRegularExpression('/^[0-9A-Z]{26}$/', $id);
        }
    }

    public function test_every_request_gets_its_own_generated_id(): void
    {
        $first = $this->getJson('/api/v6/async/products')->headers->get('X-Correlation-Id');
        $second = $this->getJson('/api/v6/async/products')->headers->get('X-Correlation-Id');

        $this->assertNotSame($first, $second);
    }

    public function test_the_context_holds_the_id_of_the_current_request(): void
    {
        $this->getJson('/api/v6/async/products', ['X-Correlation-Id' => 'trace-me-0001']);

        $this->assertSame('trace-me-0001', app(CorrelationContext::class)->id());
    }
}
