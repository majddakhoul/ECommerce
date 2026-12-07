<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateAlertWebhook
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('alerts.webhook_token');

        if ($expected === '') {
            throw new ApiException('The alert webhook is not configured.', 503);
        }

        if (!hash_equals($expected, (string) $request->bearerToken())) {
            throw ApiException::unauthorized('Invalid alert webhook token.');
        }

        return $next($request);
    }
}
