<?php

namespace App\Jobs\Concerns;

use App\Jobs\Middleware\PropagatesCorrelationId;
use App\Support\Correlation\CorrelationContext;

trait CarriesCorrelationId
{
    public ?string $correlationId = null;

    public function captureCorrelationId(): void
    {
        $this->correlationId = app(CorrelationContext::class)->id();
    }

    public function correlationMiddleware(): PropagatesCorrelationId
    {
        return new PropagatesCorrelationId($this->correlationId);
    }
}
