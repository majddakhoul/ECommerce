<?php

namespace Tests\Unit\Logging;

use App\Logging\CorrelationProcessor;
use App\Logging\FlatJsonFormatter;
use App\Logging\SensitiveDataProcessor;
use App\Support\Correlation\CorrelationContext;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

class CorrelationProcessorTest extends TestCase
{
    public function test_it_attaches_the_current_correlation_id_to_the_log_line(): void
    {
        $context = new CorrelationContext;
        $context->set('a1b2c3');

        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'app',
            level: Level::Info,
            message: 'order created',
            context: ['order_id' => 152, 'user_id' => 7],
            extra: [],
        );

        $record = (new CorrelationProcessor($context))($record);
        $record = (new SensitiveDataProcessor)($record);
        $line = (new FlatJsonFormatter)->format($record);

        $decoded = json_decode($line, true);

        $this->assertSame('info', $decoded['level']);
        $this->assertSame('order created', $decoded['message']);
        $this->assertSame(152, $decoded['order_id']);
        $this->assertSame(7, $decoded['user_id']);
        $this->assertSame('a1b2c3', $decoded['correlation_id']);
    }

    public function test_it_leaves_the_record_untouched_when_no_correlation_id_is_set(): void
    {
        $context = new CorrelationContext;

        $record = new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'app',
            level: Level::Info,
            message: 'standalone log',
            context: [],
            extra: [],
        );

        $record = (new CorrelationProcessor($context))($record);

        $this->assertArrayNotHasKey('correlation_id', $record->extra);
    }
}
