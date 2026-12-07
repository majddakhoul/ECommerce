<?php

namespace App\Support\Alerts;

use Illuminate\Support\Facades\Cache;

class AlertFeed
{
    public function push(array $alerts): void
    {
        Cache::lock((string) config('alerts.lock_key'), (int) config('alerts.lock_seconds'))
            ->block((int) config('alerts.lock_seconds'), function () use ($alerts): void {
                $stored = array_merge(array_reverse($alerts), $this->all());

                Cache::forever((string) config('alerts.store_key'), array_slice($stored, 0, (int) config('alerts.keep')));
            });
    }

    public function recent(?string $status = null, int $limit = 50): array
    {
        $alerts = $this->all();

        if ($status !== null) {
            $alerts = array_values(array_filter($alerts, fn (array $alert) => $alert['status'] === $status));
        }

        return array_slice($alerts, 0, max(1, $limit));
    }

    public function firing(): array
    {
        $latest = [];

        foreach (array_reverse($this->all()) as $alert) {
            $latest[$alert['fingerprint']] = $alert;
        }

        return array_values(array_filter($latest, fn (array $alert) => $alert['status'] === 'firing'));
    }

    public function clear(): void
    {
        Cache::forget((string) config('alerts.store_key'));
    }

    private function all(): array
    {
        return (array) Cache::get((string) config('alerts.store_key'), []);
    }
}
