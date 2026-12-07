<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRequest
{
    private const SKIPPED_PATHS = ['metrics', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        if (!in_array(ltrim($request->path(), '/'), self::SKIPPED_PATHS, true)) {
            Log::info('request completed', [
                'method' => $request->method(),
                'path' => '/' . ltrim($request->path(), '/'),
                'status' => $response->getStatusCode(),
                'duration_ms' => round((microtime(true) - $start) * 1000, 2),
                'user_id' => auth('api')->id(),
                'instance' => config('app.instance'),
            ]);
        }

        return $response;
    }
}
