<?php

namespace App\Jobs\Middleware;

use App\Support\Correlation\CorrelationContext;
use Closure;

class PropagatesCorrelationId
{
    public function __construct(private readonly ?string $correlationId) {}

    public function handle(mixed $job, Closure $next): void
    {
        app(CorrelationContext::class)->set($this->correlationId);

        $next($job);
    }
}
