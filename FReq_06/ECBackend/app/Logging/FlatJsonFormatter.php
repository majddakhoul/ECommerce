<?php

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

class FlatJsonFormatter extends JsonFormatter
{
    public function format(LogRecord $record): string
    {
        $normalized = $this->normalizeRecord($record);

        $line = array_merge(
            [
                'level' => strtolower($record->level->name),
                'message' => $normalized['message'],
            ],
            (array) ($normalized['context'] ?? []),
            (array) ($normalized['extra'] ?? []),
            [
                'channel' => $normalized['channel'],
                'timestamp' => $record->datetime->format(DATE_ATOM),
            ]
        );

        return $this->toJson($line, true) . "\n";
    }
}
