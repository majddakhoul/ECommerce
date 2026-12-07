<?php

namespace Tests\Feature\V6;

use Illuminate\Support\Facades\Log;
use Tests\ApiTestCase;

class AlertWebhookTest extends ApiTestCase
{
    private const TOKEN = 'unit-test-alert-token';

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logFile = tempnam(sys_get_temp_dir(), 'req6-alert-');

        config([
            'alerts.webhook_token' => self::TOKEN,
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

    private function loggedLines(string $message): array
    {
        $lines = array_filter(explode("\n", (string) file_get_contents($this->logFile)));
        $decoded = array_map(fn (string $line) => json_decode($line, true), $lines);

        return array_values(array_filter($decoded, fn ($line) => is_array($line) && ($line['message'] ?? null) === $message));
    }

    private function payload(string $status = 'firing', string $name = 'ServiceDown', string $severity = 'critical'): array
    {
        return [
            'version' => '4',
            'status' => $status,
            'receiver' => 'laravel',
            'alerts' => [[
                'status' => $status,
                'labels' => ['alertname' => $name, 'severity' => $severity, 'instance' => 'app2', 'job' => 'ecommerce-app2'],
                'annotations' => [
                    'summary' => 'ecommerce-app2 (app2) is not responding to scrapes',
                    'reason_for_threshold' => '30s = 6 missed scrapes at a 5s interval',
                ],
                'startsAt' => '2026-12-01T10:00:00Z',
                'endsAt' => '0001-01-01T00:00:00Z',
                'fingerprint' => 'abc123def456',
            ]],
        ];
    }

    private function sendAlerts(array $payload, ?string $token = self::TOKEN)
    {
        return $this->postJson('/api/v6/alerts/webhook', $payload, $token === null ? [] : ['Authorization' => "Bearer {$token}"]);
    }

    public function test_a_request_without_the_token_is_rejected(): void
    {
        $this->sendAlerts($this->payload(), null)->assertStatus(401);
    }

    public function test_a_request_with_the_wrong_token_is_rejected(): void
    {
        $this->sendAlerts($this->payload(), 'wrong-token')->assertStatus(401);
    }

    public function test_the_endpoint_is_closed_when_no_token_is_configured(): void
    {
        config(['alerts.webhook_token' => '']);

        $this->sendAlerts($this->payload(), 'anything')->assertStatus(503);
    }

    public function test_a_valid_payload_is_accepted(): void
    {
        $this->sendAlerts($this->payload())->assertStatus(202)->assertJsonPath('data.received', 1);
    }

    public function test_a_malformed_payload_is_a_validation_error(): void
    {
        $this->sendAlerts(['alerts' => [['status' => 'exploding', 'labels' => []]]])->assertStatus(422);
        $this->sendAlerts(['nothing' => true])->assertStatus(422);
    }

    public function test_a_critical_alert_is_written_to_the_log_as_critical(): void
    {
        $this->sendAlerts($this->payload());

        $lines = $this->loggedLines('alert firing');

        $this->assertCount(1, $lines);
        $this->assertSame('critical', $lines[0]['level']);
        $this->assertSame('ServiceDown', $lines[0]['alertname']);
        $this->assertSame('app2', $lines[0]['instance']);
        $this->assertNotEmpty($lines[0]['correlation_id']);
    }

    public function test_a_warning_alert_is_logged_as_a_warning_and_a_resolution_as_info(): void
    {
        $this->sendAlerts($this->payload('firing', 'QueueBacklogGrowing', 'warning'));
        $this->sendAlerts($this->payload('resolved', 'QueueBacklogGrowing', 'warning'));

        $this->assertSame('warning', $this->loggedLines('alert firing')[0]['level']);
        $this->assertSame('info', $this->loggedLines('alert resolved')[0]['level']);
    }

    public function test_an_administrator_reads_the_received_alerts(): void
    {
        $this->sendAlerts($this->payload());

        $this->actingAsApi($this->admin())
            ->getJson('/api/v6/async/admin/alerts')
            ->assertOk()
            ->assertJsonPath('data.firing.0.alertname', 'ServiceDown')
            ->assertJsonPath('data.firing.0.instance', 'app2')
            ->assertJsonPath('data.recent.0.reason_for_threshold', '30s = 6 missed scrapes at a 5s interval');
    }

    public function test_a_resolved_alert_leaves_the_firing_list(): void
    {
        $this->sendAlerts($this->payload());
        $this->sendAlerts($this->payload('resolved'));

        $this->actingAsApi($this->admin())
            ->getJson('/api/v6/sync/admin/alerts')
            ->assertOk()
            ->assertJsonCount(0, 'data.firing')
            ->assertJsonPath('data.recent.0.status', 'resolved');
    }

    public function test_the_list_can_be_filtered_and_limited(): void
    {
        $this->sendAlerts($this->payload());
        $this->sendAlerts($this->payload('resolved'));
        $this->sendAlerts($this->payload('firing', 'HighServerErrorRate'));

        $admin = $this->actingAsApi($this->admin());

        $admin->getJson('/api/v6/async/admin/alerts?status=resolved')->assertOk()->assertJsonCount(1, 'data.recent');
        $admin->getJson('/api/v6/async/admin/alerts?limit=2')->assertOk()->assertJsonCount(2, 'data.recent');
        $admin->getJson('/api/v6/async/admin/alerts?status=nope')->assertStatus(422);
    }

    public function test_the_store_keeps_only_the_configured_number_of_alerts(): void
    {
        config(['alerts.keep' => 3]);

        foreach (range(1, 5) as $i) {
            $this->sendAlerts($this->payload('firing', "Alert{$i}"));
        }

        $this->actingAsApi($this->admin())
            ->getJson('/api/v6/async/admin/alerts?limit=100')
            ->assertOk()
            ->assertJsonCount(3, 'data.recent')
            ->assertJsonPath('data.recent.0.alertname', 'Alert5');
    }

    public function test_a_customer_cannot_read_or_clear_the_alerts(): void
    {
        $this->sendAlerts($this->payload());

        $member = $this->actingAsApi($this->member());

        $member->getJson('/api/v6/async/admin/alerts')->assertStatus(403);
        $member->deleteJson('/api/v6/async/admin/alerts')->assertStatus(403);
    }

    public function test_reading_the_alerts_needs_a_login(): void
    {
        $this->getJson('/api/v6/async/admin/alerts')->assertStatus(401);
    }

    public function test_an_administrator_can_clear_the_alerts(): void
    {
        $this->sendAlerts($this->payload());

        $admin = $this->actingAsApi($this->admin());
        $admin->deleteJson('/api/v6/async/admin/alerts')->assertOk();
        $admin->getJson('/api/v6/async/admin/alerts')->assertJsonCount(0, 'data.recent');
    }
}
