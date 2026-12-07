<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

class SensitiveDataProcessor implements ProcessorInterface
{
    public const MASK = '***REDACTED***';

    private const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'token',
        'authorization',
        'secret',
        'api_key',
        'api-key',
        'apikey',
        'cookie',
        'private_key',
        'credential',
    ];

    private const VALUE_PATTERNS = [
        '/\bBearer\s+[A-Za-z0-9\-._~+\/]+=*/i' => 'Bearer ' . self::MASK,
        '/\beyJ[A-Za-z0-9_-]{5,}\.[A-Za-z0-9_-]{5,}\.[A-Za-z0-9_-]*/' => self::MASK,
        '/((?:password|passwd|token|secret|api[_-]?key|authorization)[A-Za-z_]*["\']?\s*[:=]\s*)("[^"]*"|\'[^\']*\'|[^\s,&;}"\']+)/i' => '$1' . self::MASK,
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->scrubString($record->message),
            context: $this->scrub($record->context),
            extra: $this->scrub($record->extra),
        );
    }

    private function scrub(array $data): array
    {
        $scrubbed = [];

        foreach ($data as $key => $value) {
            $scrubbed[$key] = $this->isSensitiveKey((string) $key) ? self::MASK : $this->scrubValue($value);
        }

        return $scrubbed;
    }

    private function scrubValue(mixed $value): mixed
    {
        return match (true) {
            is_array($value) => $this->scrub($value),
            is_string($value) => $this->scrubString($value),
            $value instanceof Throwable => $this->describe($value),
            default => $value,
        };
    }

    private function describe(Throwable $throwable): array
    {
        return [
            'class' => $throwable::class,
            'message' => $this->scrubString($throwable->getMessage()),
            'code' => $throwable->getCode(),
            'file' => $throwable->getFile() . ':' . $throwable->getLine(),
        ];
    }

    private function scrubString(string $value): string
    {
        foreach (self::VALUE_PATTERNS as $pattern => $replacement) {
            $value = preg_replace($pattern, $replacement, $value) ?? $value;
        }

        return $value;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        foreach (self::SENSITIVE_KEYS as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }
}
