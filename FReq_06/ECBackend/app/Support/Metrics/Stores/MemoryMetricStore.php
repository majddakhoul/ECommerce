<?php

namespace App\Support\Metrics\Stores;

class MemoryMetricStore implements MetricStore
{
    private array $values = [];

    private array $series = [];

    public function increment(string $key, int $step = 1): void
    {
        $this->values[$key] = ($this->values[$key] ?? 0) + $step;
    }

    public function read(string $key): int
    {
        return $this->values[$key] ?? 0;
    }

    public function register(string $family, string $signature, array $labels): void
    {
        $this->series[$family][$signature] = $labels;
    }

    public function series(string $family): array
    {
        return $this->series[$family] ?? [];
    }
}
