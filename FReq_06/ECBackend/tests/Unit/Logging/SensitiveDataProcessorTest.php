<?php

namespace Tests\Unit\Logging;

use App\Logging\FlatJsonFormatter;
use App\Logging\SensitiveDataProcessor;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class SensitiveDataProcessorTest extends TestCase
{
    public function test_it_redacts_sensitive_keys_in_the_context(): void
    {
        $processor = new SensitiveDataProcessor;

        $record = $this->record([
            'email' => 'user@example.com',
            'password' => 'super-secret',
            'token' => 'abc.def.ghi',
            'authorization' => 'Bearer abc.def.ghi',
            'order_id' => 152,
        ]);

        $processed = $processor($record);

        $this->assertSame('user@example.com', $processed->context['email']);
        $this->assertSame(152, $processed->context['order_id']);
        $this->assertSame('***REDACTED***', $processed->context['password']);
        $this->assertSame('***REDACTED***', $processed->context['token']);
        $this->assertSame('***REDACTED***', $processed->context['authorization']);
    }

    public function test_it_redacts_sensitive_keys_nested_inside_the_context(): void
    {
        $processor = new SensitiveDataProcessor;

        $record = $this->record([
            'request' => [
                'email' => 'user@example.com',
                'password_confirmation' => 'super-secret',
            ],
        ]);

        $processed = $processor($record);

        $this->assertSame('***REDACTED***', $processed->context['request']['password_confirmation']);
        $this->assertSame('user@example.com', $processed->context['request']['email']);
    }

    public function test_the_rendered_log_line_never_contains_the_password_or_token(): void
    {
        $record = $this->record([
            'password' => 'super-secret',
            'token' => 'abc.def.ghi',
            'order_id' => 152,
            'user_id' => 7,
        ], 'order created');

        $processed = (new SensitiveDataProcessor)($record);
        $line = (new FlatJsonFormatter)->format($processed);

        $this->assertStringNotContainsString('super-secret', $line);
        $this->assertStringNotContainsString('abc.def.ghi', $line);

        $decoded = json_decode($line, true);

        $this->assertSame('info', $decoded['level']);
        $this->assertSame('order created', $decoded['message']);
        $this->assertSame(152, $decoded['order_id']);
        $this->assertSame(7, $decoded['user_id']);
    }

    public function test_it_redacts_a_bearer_token_inside_the_message(): void
    {
        $processed = (new SensitiveDataProcessor)($this->record([], 'call failed with Bearer abc.DEF-123_xyz for the user'));

        $this->assertStringNotContainsString('abc.DEF-123_xyz', $processed->message);
        $this->assertStringContainsString('call failed with', $processed->message);
    }

    public function test_it_redacts_a_jwt_found_in_any_string_value(): void
    {
        $jwt = 'eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxMjM0NTY3ODkwIn0.dozjgNryP4J3jVmNHl0w5N_XgL0n3I9PK_aBcDeF';

        $processed = (new SensitiveDataProcessor)($this->record(['response' => ['body' => "issued {$jwt} to client"]]));

        $this->assertStringNotContainsString($jwt, json_encode($processed->context));
        $this->assertStringContainsString('issued', $processed->context['response']['body']);
    }

    public function test_it_redacts_secret_pairs_written_inside_a_string(): void
    {
        $payload = json_encode(['email' => 'a@b.c', 'password' => 'hunter2-value', 'api_key' => 'k-9988']);

        $processed = (new SensitiveDataProcessor)($this->record(['payload' => $payload], 'got password=hunter2-value&x=1'));

        $this->assertStringNotContainsString('hunter2-value', $processed->message . $processed->context['payload']);
        $this->assertStringNotContainsString('k-9988', $processed->context['payload']);
        $this->assertStringContainsString('a@b.c', $processed->context['payload']);
    }

    public function test_it_redacts_secrets_inside_an_exception_message(): void
    {
        $processed = (new SensitiveDataProcessor)($this->record([
            'exception' => new RuntimeException('connect failed password=db-pass-77 host=db'),
        ]));

        $this->assertSame(RuntimeException::class, $processed->context['exception']['class']);
        $this->assertStringNotContainsString('db-pass-77', $processed->context['exception']['message']);
        $this->assertStringContainsString('host=db', $processed->context['exception']['message']);
    }

    public function test_it_keeps_ordinary_values_untouched(): void
    {
        $processed = (new SensitiveDataProcessor)($this->record([
            'order_id' => 152,
            'status' => 'pending',
            'path' => '/api/v6/async/orders',
            'duration_ms' => 12.5,
            'correlation_id' => '01JABCDEFGHJKMNPQRSTVWXYZ0',
        ], 'order created'));

        $this->assertSame('order created', $processed->message);
        $this->assertSame(152, $processed->context['order_id']);
        $this->assertSame('/api/v6/async/orders', $processed->context['path']);
        $this->assertSame('01JABCDEFGHJKMNPQRSTVWXYZ0', $processed->context['correlation_id']);
    }

    private function record(array $context, string $message = 'test'): LogRecord
    {
        return new LogRecord(
            datetime: new DateTimeImmutable,
            channel: 'test',
            level: Level::Info,
            message: $message,
            context: $context,
            extra: [],
        );
    }
}
