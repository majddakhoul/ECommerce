<?php

namespace Tests\Unit\Logging;

use App\Logging\FlatJsonFormatter;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class FlatJsonFormatterTest extends TestCase
{
    public function test_a_record_without_context_still_renders_one_valid_line(): void
    {
        $line = (new FlatJsonFormatter)->format($this->record([]));

        $decoded = json_decode($line, true);

        $this->assertSame('info', $decoded['level']);
        $this->assertSame('plain message', $decoded['message']);
        $this->assertSame(1, substr_count($line, "\n"));
    }

    public function test_an_exception_in_the_context_keeps_its_class_and_message(): void
    {
        $line = (new FlatJsonFormatter)->format($this->record(['exception' => new RuntimeException('db down')]));

        $decoded = json_decode($line, true);

        $this->assertSame('RuntimeException', $decoded['exception']['class']);
        $this->assertSame('db down', $decoded['exception']['message']);
    }

    private function record(array $context): LogRecord
    {
        return new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'app',
            level: Level::Info,
            message: 'plain message',
            context: $context,
            extra: [],
        );
    }
}
