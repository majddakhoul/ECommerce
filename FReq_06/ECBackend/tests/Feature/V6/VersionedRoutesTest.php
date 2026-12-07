<?php

namespace Tests\Feature\V6;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\ApiTestCase;

class VersionedRoutesTest extends ApiTestCase
{
    public static function prefixes(): array
    {
        $cases = [];

        foreach (['v4', 'v5', 'v6'] as $version) {
            foreach (['sync', 'async'] as $mode) {
                $cases["{$version} {$mode}"] = [$version, $mode];
            }
        }

        return $cases;
    }

    #[DataProvider('prefixes')]
    public function test_login_and_catalog_work_under_every_prefix(string $version, string $mode): void
    {
        $user = User::factory()->create(['email' => 'versions@example.com']);
        $user->assignRole('user');
        $product = $this->makeProduct(['name' => 'Everywhere', 'stock' => 3]);

        $login = $this->postJson("/api/{$version}/{$mode}/auth/login", [
            'email' => 'versions@example.com',
            'password' => 'password',
        ])->assertOk()->assertHeader('X-Processing-Mode', $mode);

        $this->app['auth']->forgetGuards();

        $this->withToken($login->json('data.access_token'))
            ->getJson("/api/{$version}/{$mode}/products/{$product->id}")
            ->assertOk()
            ->assertHeader('X-Processing-Mode', $mode)
            ->assertJsonPath('data.name', 'Everywhere')
            ->assertJsonPath('data.stock', 3);
    }

    public function test_route_names_follow_the_version_and_the_mode(): void
    {
        foreach (['v4', 'v5', 'v6'] as $version) {
            foreach (['sync', 'async'] as $mode) {
                $this->assertStringEndsWith(
                    "/api/{$version}/{$mode}/orders",
                    route("{$version}.{$mode}.orders.store")
                );
            }
        }
    }

    public function test_the_alert_routes_exist_only_in_version_six(): void
    {
        $this->assertStringEndsWith('/api/v6/alerts/webhook', route('v6.alerts.webhook'));
        $this->assertStringEndsWith('/api/v6/async/admin/alerts', route('v6.async.admin.alerts.index'));
        $this->assertStringEndsWith('/api/v6/sync/admin/alerts', route('v6.sync.admin.alerts.index'));

        $this->getJson('/api/v5/alerts/webhook')->assertStatus(404);
        $this->getJson('/api/v5/async/admin/alerts')->assertStatus(404);
    }

    public function test_an_unknown_version_still_returns_the_json_404(): void
    {
        $this->getJson('/api/v7/async/products')->assertStatus(404)->assertJsonPath('status', false);
    }
}
