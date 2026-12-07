<?php

namespace App\Logging;

use App\Support\Correlation\CorrelationContext;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class CorrelationProcessor implements ProcessorInterface
{
    public function __construct(private readonly CorrelationContext $context) {}

    public function __invoke(LogRecord $record): LogRecord
    {
        $id = $this->context->id();

        if ($id === null) {
            return $record;
        }

        return $record->with(extra: $record->extra + ['correlation_id' => $id]);
    }
}
