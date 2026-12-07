<?php

namespace App\Support\Metrics;

use App\Support\Metrics\Stores\MetricStore;

class PrometheusMetrics
{
    public const REQUESTS = 'ecommerce_http_requests_total';

    public const DURATION = 'ecommerce_http_request_duration_seconds';

    public const ERRORS = 'ecommerce_http_server_errors_total';

    private const BUCKETS = [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];

    private const HELP = [
        self::REQUESTS => 'Total HTTP requests handled by this instance',
        self::DURATION => 'HTTP request duration in seconds, as seen by this instance',
        self::ERRORS => 'Total HTTP 5xx responses returned by this instance',
    ];

    public function __construct(private readonly MetricStore $store) {}

    public function observeRequest(string $method, string $route, int $status, float $durationSeconds): void
    {
        $labels = [
            'instance' => (string) config('app.instance'),
            'method' => $method,
            'route' => $route,
        ];

        $this->count(self::REQUESTS, $labels + ['status' => (string) $status]);
        $this->observe(self::DURATION, $labels, $durationSeconds);

        if ($status >= 500) {
            $this->count(self::ERRORS, $labels);
        }
    }

    public function render(): string
    {
        $lines = [];

        foreach ([self::REQUESTS, self::ERRORS] as $name) {
            $lines[] = "# HELP {$name} " . self::HELP[$name];
            $lines[] = "# TYPE {$name} counter";

            foreach ($this->store->series($name) as $signature => $labels) {
                $lines[] = $this->sample($name, $labels, $this->store->read($this->counterKey($name, $signature)));
            }
        }

        $name = self::DURATION;
        $lines[] = "# HELP {$name} " . self::HELP[$name];
        $lines[] = "# TYPE {$name} histogram";

        foreach ($this->store->series($name) as $signature => $labels) {
            foreach (self::BUCKETS as $bound) {
                $lines[] = $this->sample(
                    $name . '_bucket',
                    $labels + ['le' => $this->formatBound($bound)],
                    $this->store->read($this->histogramKey($name, $signature, 'bucket:' . $bound))
                );
            }

            $count = $this->store->read($this->histogramKey($name, $signature, 'count'));
            $sumMicros = $this->store->read($this->histogramKey($name, $signature, 'sum_us'));

            $lines[] = $this->sample($name . '_bucket', $labels + ['le' => '+Inf'], $count);
            $lines[] = $this->sample($name . '_sum', $labels, round($sumMicros / 1_000_000, 6));
            $lines[] = $this->sample($name . '_count', $labels, $count);
        }

        return implode("\n", $lines) . "\n";
    }

    private function count(string $name, array $labels): void
    {
        $signature = $this->signature($labels);

        $this->store->register($name, $signature, $labels);
        $this->store->increment($this->counterKey($name, $signature));
    }

    private function observe(string $name, array $labels, float $value): void
    {
        $signature = $this->signature($labels);

        $this->store->register($name, $signature, $labels);

        foreach (self::BUCKETS as $bound) {
            if ($value <= $bound) {
                $this->store->increment($this->histogramKey($name, $signature, 'bucket:' . $bound));
            }
        }

        $this->store->increment($this->histogramKey($name, $signature, 'count'));
        $this->store->increment($this->histogramKey($name, $signature, 'sum_us'), (int) round($value * 1_000_000));
    }

    private function signature(array $labels): string
    {
        ksort($labels);

        return md5(json_encode($labels));
    }

    private function counterKey(string $name, string $signature): string
    {
        return $name . ':' . $signature;
    }

    private function histogramKey(string $name, string $signature, string $suffix): string
    {
        return $name . ':' . $suffix . ':' . $signature;
    }

    private function sample(string $name, array $labels, int|float $value): string
    {
        $pairs = [];

        foreach ($labels as $label => $labelValue) {
            $pairs[] = $label . '="' . addcslashes((string) $labelValue, "\"\\\n") . '"';
        }

        return $name . '{' . implode(',', $pairs) . '} ' . $value;
    }

    private function formatBound(float $bound): string
    {
        return rtrim(rtrim(sprintf('%.3f', $bound), '0'), '.');
    }
}
