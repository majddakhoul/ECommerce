<?php

namespace App\Services\Alerts;

use App\Support\Alerts\AlertFeed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AlertService
{
    public const FIRING = 'firing';

    public const RESOLVED = 'resolved';

    public function __construct(private readonly AlertFeed $feed) {}

    public function receive(array $alerts): int
    {
        $records = array_map(fn (array $alert) => $this->normalize($alert), $alerts);

        foreach ($records as $record) {
            $this->log($record);
        }

        $this->feed->push($records);

        return count($records);
    }

    public function recent(?string $status, int $limit): array
    {
        return $this->feed->recent($status, $limit);
    }

    public function firing(): array
    {
        return $this->feed->firing();
    }

    public function clear(): void
    {
        $this->feed->clear();
    }

    private function normalize(array $alert): array
    {
        $labels = $this->strings($alert['labels'] ?? []);
        $annotations = $this->strings($alert['annotations'] ?? []);

        return [
            'fingerprint' => (string) ($alert['fingerprint'] ?? md5(json_encode($labels))),
            'status' => $alert['status'] === self::RESOLVED ? self::RESOLVED : self::FIRING,
            'alertname' => $labels['alertname'] ?? 'unknown',
            'severity' => $labels['severity'] ?? 'none',
            'instance' => $labels['instance'] ?? ($labels['queue'] ?? null),
            'job' => $labels['job'] ?? null,
            'summary' => $annotations['summary'] ?? null,
            'description' => $annotations['description'] ?? null,
            'reason_for_threshold' => $annotations['reason_for_threshold'] ?? null,
            'starts_at' => $alert['startsAt'] ?? null,
            'ends_at' => $alert['endsAt'] ?? null,
            'received_at' => now()->toIso8601String(),
            'labels' => $labels,
        ];
    }

    private function log(array $record): void
    {
        $context = [
            'alertname' => $record['alertname'],
            'severity' => $record['severity'],
            'instance' => $record['instance'],
            'status' => $record['status'],
            'summary' => $record['summary'],
            'fingerprint' => $record['fingerprint'],
        ];

        if ($record['status'] === self::RESOLVED) {
            Log::info('alert resolved', $context);

            return;
        }

        $record['severity'] === 'critical'
            ? Log::critical('alert firing', $context)
            : Log::warning('alert firing', $context);
    }

    private function strings(mixed $values): array
    {
        $limit = (int) config('alerts.field_limit');
        $clean = [];

        foreach ((array) $values as $key => $value) {
            if (is_scalar($value)) {
                $clean[(string) $key] = Str::limit((string) $value, $limit, '');
            }
        }

        return $clean;
    }
}
