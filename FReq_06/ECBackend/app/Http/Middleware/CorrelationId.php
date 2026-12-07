<?php

namespace App\Http\Middleware;

use App\Support\Correlation\CorrelationContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelationId
{
    public const HEADER = 'X-Correlation-Id';

    private const ACCEPTED = '/^[A-Za-z0-9._:-]{8,64}$/';

    public function __construct(private readonly CorrelationContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $id = $this->resolve($request);

        $this->context->set($id);
        $request->headers->set(self::HEADER, $id);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }

    private function resolve(Request $request): string
    {
        $incoming = (string) $request->headers->get(self::HEADER);

        return preg_match(self::ACCEPTED, $incoming) === 1 ? $incoming : (string) Str::ulid();
    }
}
