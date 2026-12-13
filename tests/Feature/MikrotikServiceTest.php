<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\RadiusLog;
use App\Services\CustomerService;
use App\Services\Mikrotik\FakeGateway;
use App\Services\Mikrotik\MikrotikGateway;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class MikrotikServiceTest extends TestCase
{
    use MakesData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFake();
    }

    public function test_fake_driver_is_bound_in_tests(): void
    {
        $this->assertInstanceOf(FakeGateway::class, app(MikrotikGateway::class));
    }

    public function test_no_router_means_skipped_not_failed(): void
    {
        $r = app(MikrotikService::class)->sync($this->customer());
        $this->assertTrue($r['ok']);
        $this->assertTrue($r['skipped']);
    }

    public function test_sync_creates_secret_and_profile(): void
    {
        $router = $this->router();
        $c = $this->customer(null, $this->package(['name' => 'Gold 20', 'speed_mbps' => 20]), ['is_static_ip' => true, 'static_ip' => '10.1.1.9']);

        $r = app(MikrotikService::class)->sync($c);

        $this->assertTrue($r['ok']);
        $this->assertFalse($r['skipped']);
        $secret = FakeGateway::$secrets[$router->id][$c->username];
        $this->assertSame($c->pppoe_password, $secret['password']);
        $this->assertSame('pkg-gold-20', $secret['profile']);
        $this->assertFalse($secret['disabled']);
        $this->assertSame('10.1.1.9', $secret['remote-address']);
        $this->assertSame('20', FakeGateway::$profiles[$router->id]['pkg-gold-20']);
        $this->assertSame($router->id, $c->fresh()->router_id);
        $this->assertNotNull($c->fresh()->synced_at);
    }

    public function test_inactive_customer_is_pushed_disabled_and_kicked(): void
    {
        $router = $this->router();
        $c = $this->customer(null, null, ['status' => 'expired']);
        FakeGateway::$active[$router->id] = [$c->username];

        app(MikrotikService::class)->sync($c);

        $this->assertTrue(FakeGateway::$secrets[$router->id][$c->username]['disabled']);
        $this->assertSame([], FakeGateway::$active[$router->id]);
    }

    public function test_pop_specific_router_wins_over_default(): void
    {
        $default = $this->router(['name' => 'default']);
        $pop = $this->pop();
        $specific = $this->router(['name' => 'specific', 'pop_id' => $pop->id]);
        $svc = app(MikrotikService::class);

        $this->assertSame($specific->id, $svc->routerFor($this->customer($pop))->id);
        $this->assertSame($default->id, $svc->routerFor($this->customer())->id);
    }

    public function test_inactive_router_is_ignored(): void
    {
        $this->router(['is_active' => false]);
        $this->assertNull(app(MikrotikService::class)->routerFor($this->customer()));
    }

    public function test_failure_is_reported_logged_and_never_thrown(): void
    {
        $this->router();
        $c = $this->customer();
        FakeGateway::$failing = true;

        $r = app(MikrotikService::class)->sync($c);

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('unreachable', $r['message']);
        $this->assertSame('Fake router unreachable', $c->fresh()->sync_error);
        $this->assertSame(1, RadiusLog::query()->where('level', 'error')->count());
    }

    public function test_remove_deletes_secret(): void
    {
        $router = $this->router();
        $c = $this->customer();
        $svc = app(MikrotikService::class);
        $svc->sync($c);
        $svc->remove($c);
        $this->assertArrayNotHasKey($c->username, FakeGateway::$secrets[$router->id]);
    }

    public function test_test_router_records_status(): void
    {
        $router = $this->router();
        $svc = app(MikrotikService::class);
        $this->assertTrue($svc->testRouter($router)['ok']);
        $this->assertStringStartsWith('ok:', $router->fresh()->last_status);

        FakeGateway::$failing = true;
        $this->assertFalse($svc->testRouter($router)['ok']);
        $this->assertStringStartsWith('error:', $router->fresh()->last_status);
    }

    public function test_router_password_is_encrypted_at_rest(): void
    {
        $router = $this->router(['password' => 'super-secret']);
        $raw = \DB::table('routers')->where('id', $router->id)->value('password');
        $this->assertNotSame('super-secret', $raw);
        $this->assertSame('super-secret', $router->fresh()->password);
    }

    public function test_sync_online_marks_online_and_offline(): void
    {
        $router = $this->router();
        $a = $this->customer(null, null, ['is_online' => false]);
        $b = $this->customer(null, null, ['is_online' => true, 'session_bytes_in' => 99]);
        FakeGateway::$active[$router->id] = [
            ['name' => $a->username, 'bytes_in' => 5_242_880, 'bytes_out' => 1_048_576, 'address' => '10.1.1.9', 'uptime' => '2h3m'],
        ];

        $r = app(MikrotikService::class)->syncOnline();

        $this->assertSame(['routers' => 1, 'failed' => 0, 'online' => 1], $r);
        $a = $a->fresh();
        $this->assertTrue($a->is_online);
        $this->assertSame(5242880, $a->session_bytes_in);
        $this->assertSame(1048576, $a->session_bytes_out);
        $this->assertSame('10.1.1.9', $a->session_ip);
        $this->assertSame('2h3m', $a->session_uptime);
        $this->assertSame('↓ 5.0 MB / ↑ 1.0 MB', $a->session_usage_label);

        $b = $b->fresh();
        $this->assertFalse($b->is_online);
        $this->assertNull($b->session_bytes_in);
    }

    public function test_sync_online_does_not_mark_offline_when_router_unreachable(): void
    {
        $this->router();
        $b = $this->customer(null, null, ['is_online' => true]);
        FakeGateway::$failing = true;

        $r = app(MikrotikService::class)->syncOnline();

        $this->assertSame(1, $r['failed']);
        $this->assertTrue($b->fresh()->is_online);
    }

    public function test_online_customers_page_syncs_live_usage_from_router(): void
    {
        $admin = $this->admin();
        $router = $this->router();
        $online = $this->customer(null, null, ['status' => 'active', 'is_online' => false]);
        $offline = $this->customer(null, null, ['status' => 'active', 'is_online' => true]);
        FakeGateway::$active[$router->id] = [
            ['name' => $online->username, 'bytes_in' => 10_485_760, 'bytes_out' => 2_097_152, 'address' => '10.9.9.1', 'uptime' => '45m'],
        ];

        $this->actingAs($admin)->get('/admin/customers/online')
            ->assertOk()
            ->assertSee('Live from MikroTik')
            ->assertSee($online->username)
            ->assertDontSee($offline->username)
            ->assertSee('↓ 10.0 MB');

        $this->actingAs($admin)->get('/admin/customers/offline')
            ->assertOk()
            ->assertSee($offline->username)
            ->assertDontSee($online->username);
    }

    public function test_sync_online_handles_numeric_usernames_without_decimal_cast_error(): void
    {
        $router = $this->router();
        $numeric = $this->customer(null, null, ['username' => '112233', 'status' => 'active', 'is_online' => false]);
        $peer = $this->customer(null, null, ['username' => 'max@farhan12', 'status' => 'active', 'is_online' => true]);
        FakeGateway::$active[$router->id] = [
            ['name' => '112233', 'bytes_in' => 1000, 'bytes_out' => 2000, 'address' => '10.76.66.204', 'uptime' => '1d9h31m9s'],
        ];

        $r = app(MikrotikService::class)->syncOnline();

        $this->assertSame(1, $r['online']);
        $this->assertTrue($numeric->fresh()->is_online);
        $this->assertSame('10.76.66.204', $numeric->fresh()->session_ip);
        $this->assertFalse($peer->fresh()->is_online);
        $this->assertNull($peer->fresh()->session_bytes_in);
    }

    public function test_package_change_updates_profile_and_kicks_session(): void
    {
        $router = $this->router();
        $c = $this->customer();
        $new = $this->package(['name' => 'Fast 50', 'price' => 900, 'speed_mbps' => 50]);
        FakeGateway::$active[$router->id] = [$c->username];

        app(CustomerService::class)->changePackage($c, $new->id);

        $this->assertSame('pkg-fast-50', FakeGateway::$secrets[$router->id][$c->username]['profile']);
        $this->assertSame([], FakeGateway::$active[$router->id]);
        $this->assertEquals(900, $c->fresh()->bill_amount);
    }

    public function test_customer_service_flow_pushes_state_to_router(): void
    {
        $router = $this->router();
        $svc = app(CustomerService::class);
        $c = $svc->create($this->customerPayload($this->pop(), $this->package(), ['username' => 'flow1', 'cid' => '77001']), null)['customer'];
        $this->assertSame('pending', $c->status);
        $this->assertTrue(FakeGateway::$secrets[$router->id]['flow1']['disabled']);

        $svc->approve($c);
        $this->assertSame('active', $c->fresh()->status);
        $this->assertFalse(FakeGateway::$secrets[$router->id]['flow1']['disabled']);
        $this->assertNotNull($c->fresh()->expire_date);

        $svc->changeStatus($c->fresh(), 'disable');
        $this->assertTrue(FakeGateway::$secrets[$router->id]['flow1']['disabled']);

        $svc->changeStatus($c->fresh(), 'close');
        $this->assertSame('closed', $c->fresh()->status);

        $svc->delete($c->fresh());
        $this->assertArrayNotHasKey('flow1', FakeGateway::$secrets[$router->id]);
        $this->assertNull(Customer::query()->where('username', 'flow1')->first());
    }
}
