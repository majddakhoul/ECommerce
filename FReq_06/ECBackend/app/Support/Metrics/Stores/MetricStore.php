<?php

namespace App\Support\Metrics\Stores;

interface MetricStore
{
    public function increment(string $key, int $step = 1): void;

    public function read(string $key): int;

    public function register(string $family, string $signature, array $labels): void;

    public function series(string $family): array;
}
