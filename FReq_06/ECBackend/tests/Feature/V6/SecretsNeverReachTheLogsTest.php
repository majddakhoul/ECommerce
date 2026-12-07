<?php

namespace Tests\Feature\V6;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Tests\ApiTestCase;

class SecretsNeverReachTheLogsTest extends ApiTestCase
{
    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logFile = tempnam(sys_get_temp_dir(), 'req6-log-');

        config([
            'logging.default' => 'stderr',
            'logging.channels.stderr.handler_with.stream' => $this->logFile,
            'logging.channels.stderr.level' => 'debug',
        ]);

        Log::forgetChannel('stderr');
    }

    protected function tearDown(): void
    {
        Log::forgetChannel('stderr');
        @unlink($this->logFile);

        parent::tearDown();
    }

    public function test_logging_in_leaves_neither_the_password_nor_the_token_in_the_logs(): void
    {
        $user = User::factory()->create(['email' => 'shopper@example.com']);
        $user->assignRole('user');

        $response = $this->postJson('/api/v6/async/auth/login', [
            'email' => 'shopper@example.com',
            'password' => 'password',
        ])->assertOk();

        $token = $response->json('data.access_token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/v6/async/auth/me')->assertOk();

        $logs = (string) file_get_contents($this->logFile);

        $this->assertNotSame('', $logs, 'The login produced no log line at all.');
        $this->assertStringNotContainsString($token, $logs);
        $this->assertStringNotContainsString('"password":"password"', $logs);
        $this->assertStringNotContainsString('password=password', $logs);
        $this->assertStringNotContainsString('Bearer ' . substr($token, 0, 20), $logs);
    }

    public function test_every_request_line_is_one_json_object_carrying_the_correlation_id(): void
    {
        $this->getJson('/api/v6/async/products', ['X-Correlation-Id' => 'trace-me-0002']);

        $lines = array_values(array_filter(explode("\n", (string) file_get_contents($this->logFile))));

        $this->assertNotEmpty($lines);

        foreach ($lines as $line) {
            $decoded = json_decode($line, true);

            $this->assertIsArray($decoded, "Not a JSON line: {$line}");
            $this->assertArrayHasKey('level', $decoded);
            $this->assertArrayHasKey('message', $decoded);
            $this->assertSame('trace-me-0002', $decoded['correlation_id']);
        }
    }

    public function test_a_secret_pushed_straight_into_the_logger_is_masked_too(): void
    {
        Log::info('token refresh failed', [
            'password' => 'plain-secret-1',
            'nested' => ['refresh_token' => 'refresh-secret-2'],
            'dump' => 'authorization=Bearer abc.def.ghi',
        ]);

        $logs = (string) file_get_contents($this->logFile);

        $this->assertStringNotContainsString('plain-secret-1', $logs);
        $this->assertStringNotContainsString('refresh-secret-2', $logs);
        $this->assertStringNotContainsString('abc.def.ghi', $logs);
        $this->assertStringContainsString('token refresh failed', $logs);
    }
}
