<?php

namespace App\Support\Metrics\Stores;

class ApcuMetricStore implements MetricStore
{
    private const PREFIX = 'prom';

    public static function supported(): bool
    {
        return function_exists('apcu_enabled') && apcu_enabled();
    }

    public function increment(string $key, int $step = 1): void
    {
        $key = $this->valueKey($key);

        if (!apcu_exists($key)) {
            apcu_add($key, 0);
        }

        apcu_inc($key, $step);
    }

    public function read(string $key): int
    {
        $key = $this->valueKey($key);

        return apcu_exists($key) ? (int) apcu_fetch($key) : 0;
    }

    public function register(string $family, string $signature, array $labels): void
    {
        $series = $this->series($family);

        if (!array_key_exists($signature, $series)) {
            $series[$signature] = $labels;
            apcu_store($this->seriesKey($family), $series);
        }
    }

    public function series(string $family): array
    {
        $key = $this->seriesKey($family);

        return apcu_exists($key) ? (array) apcu_fetch($key) : [];
    }

    private function valueKey(string $key): string
    {
        return self::PREFIX . ':val:' . $key;
    }

    private function seriesKey(string $family): string
    {
        return self::PREFIX . ':series:' . $family;
    }
}
