<?php

namespace Tests\Feature;

use App\Models\CustomerUsageSample;
use App\Services\Mikrotik\FakeGateway;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class CustomerUsageGraphTest extends TestCase
{
    use MakesData, RefreshDatabase;

    public function test_customer_show_records_sample_and_renders_graph(): void
    {
        $admin = $this->admin();
        $router = $this->router();
        $customer = $this->customer(null, null, ['status' => 'active', 'is_online' => false]);
        FakeGateway::$active[$router->id] = [
            ['name' => $customer->username, 'bytes_in' => 2_097_152, 'bytes_out' => 524_288, 'address' => '10.10.1.5', 'uptime' => '1h2m'],
        ];

        $this->actingAs($admin)->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Live data graph')
            ->assertSee('usageVolumeChart')
            ->assertSee('↓ 2.0 MB');

        $this->assertTrue($customer->fresh()->is_online);
        $this->assertSame(1, CustomerUsageSample::query()->where('customer_id', $customer->id)->count());
    }

    public function test_usage_live_endpoint_appends_samples_and_rates(): void
    {
        $admin = $this->admin();
        $router = $this->router();
        $customer = $this->customer(null, null, ['status' => 'active']);
        FakeGateway::$active[$router->id] = [
            ['name' => $customer->username, 'bytes_in' => 1_000_000, 'bytes_out' => 100_000, 'address' => '10.1.1.1', 'uptime' => '10m'],
        ];

        app(MikrotikService::class)->syncCustomerSession($customer);
        CustomerUsageSample::query()->where('customer_id', $customer->id)->update([
            'sampled_at' => now()->subSeconds(20),
        ]);

        FakeGateway::$active[$router->id] = [
            ['name' => $customer->username, 'bytes_in' => 3_500_000, 'bytes_out' => 600_000, 'address' => '10.1.1.1', 'uptime' => '10m20s'],
        ];

        $this->actingAs($admin)->getJson(route('customers.usage-live', $customer))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('chart.current.online', true)
            ->assertJsonStructure([
                'chart' => ['labels', 'down_mb', 'up_mb', 'down_mbps', 'up_mbps', 'current'],
            ]);

        $this->assertGreaterThanOrEqual(2, CustomerUsageSample::query()->where('customer_id', $customer->id)->count());
        $chart = $this->actingAs($admin)->getJson(route('customers.usage-live', $customer))->json('chart');
        $this->assertNotEmpty($chart['labels']);
    }
}
