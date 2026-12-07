<?php

namespace App\Http\Middleware;

use App\Support\Metrics\PrometheusMetrics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class MetricsMiddleware
{
    public function __construct(private readonly PrometheusMetrics $metrics) {}

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $current = Route::current();
        $route = $current === null ? 'unmatched' : ($current->getName() ?? '/' . ltrim($current->uri(), '/'));

        if ($route !== 'metrics') {
            $this->metrics->observeRequest(
                $request->method(),
                $route,
                $response->getStatusCode(),
                microtime(true) - $start
            );
        }

        return $response;
    }
}
