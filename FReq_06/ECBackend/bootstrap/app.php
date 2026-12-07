<?php

use App\Exceptions\ApiException;
use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\AuthenticateAlertWebhook;
use App\Http\Middleware\ConditionalGet;
use App\Http\Middleware\CorrelationId;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\LogRequest;
use App\Http\Middleware\MetricsMiddleware;
use App\Http\Middleware\PerformanceHeaders;
use App\Http\Middleware\PerformanceMiddleware;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServedBy;
use App\Http\Middleware\SetProcessingMode;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['auth:api', 'active']]
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'performance' => PerformanceMiddleware::class,
            'perf.headers' => PerformanceHeaders::class,
            'perf.etag' => ConditionalGet::class,
            'processing' => SetProcessingMode::class,
            'alert.token' => AuthenticateAlertWebhook::class,
        ]);

        $middleware->throttleApi('api');
        $middleware->prepend(CorrelationId::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->append(ServedBy::class);
        $middleware->append(MetricsMiddleware::class);
        $middleware->append(LogRequest::class);
        $middleware->api(append: [PerformanceMiddleware::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([ApiException::class]);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiExceptionRenderer::render($e);
            }

            return null;
        });
    })->create();
