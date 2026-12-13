<?php

namespace Tests\Feature;

use App\Services\Mikrotik\MikrotikGateway;
use App\Services\Mikrotik\RouterOsClient;
use App\Services\Mikrotik\RouterOsGateway;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

/** Exercises the real RouterOS wire protocol over TCP against scripts/mock-routeros.php. */
class RouterOsGatewayTcpTest extends TestCase
{
    use MakesData, RefreshDatabase;

    private const PORT = 18728;

    /** @var resource|null */
    private $proc = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->proc = proc_open(
            [PHP_BINARY, base_path('scripts/mock-routeros.php'), (string) self::PORT, 'api', 'secret'],
            [0 => ['pipe', 'r'], 1 => ['file', 'php://stderr', 'w'], 2 => ['file', 'php://stderr', 'w']],
            $pipes,
        );
        $up = false;
        for ($i = 0; $i < 50 && ! $up; $i++) {
            $s = @stream_socket_client('tcp://127.0.0.1:'.self::PORT, $e, $m, 0.2);
            if ($s) {
                fclose($s);
                $up = true;
            } else {
                usleep(100_000);
            }
        }
        if (! $up) {
            $this->markTestSkipped('Could not start the mock RouterOS server.');
        }
        $this->app->singleton(MikrotikGateway::class, fn () => new RouterOsGateway(3));
        $this->app->singleton(MikrotikService::class);
    }

    protected function tearDown(): void
    {
        if ($this->proc) {
            proc_terminate($this->proc);
            proc_close($this->proc);
        }
        parent::tearDown();
    }

    private function dump(): array
    {
        $c = new RouterOsClient('127.0.0.1', self::PORT, 3);
        $c->connect('api', 'secret');
        $json = $c->command('/mock/dump')[0]['json'];
        $c->disconnect();

        return json_decode($json, true);
    }

    private function realRouter(array $o = [])
    {
        return $this->router($o + ['host' => '127.0.0.1', 'port' => self::PORT, 'username' => 'api', 'password' => 'secret']);
    }

    public function test_connection_test_reports_identity_and_version(): void
    {
        $r = app(MikrotikService::class)->testRouter($this->realRouter());
        $this->assertTrue($r['ok'], $r['message']);
        $this->assertStringContainsString('mock-router', $r['message']);
        $this->assertStringContainsString('7.14', $r['message']);
    }

    public function test_wrong_password_is_reported_without_throwing(): void
    {
        $r = app(MikrotikService::class)->testRouter($this->realRouter(['password' => 'nope']));
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('invalid user name or password', $r['message']);
    }

    public function test_unreachable_router_fails_cleanly_and_is_logged(): void
    {
        $this->realRouter(['port' => 1]);
        $c = $this->customer();
        $r = app(MikrotikService::class)->sync($c);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Cannot connect', $r['message']);
        $this->assertDatabaseHas('radius_logs', ['username' => $c->username, 'level' => 'error']);
    }

    public function test_sync_creates_then_updates_secret_and_profile_over_tcp(): void
    {
        $this->realRouter();
        $pkg = $this->package(['name' => 'Gold 20', 'speed_mbps' => 20]);
        $c = $this->customer(null, $pkg, ['is_static_ip' => true, 'static_ip' => '10.5.5.5']);
        $svc = app(MikrotikService::class);

        $this->assertTrue($svc->sync($c)['ok']);
        $state = $this->dump();
        $this->assertCount(1, $state['profiles']);
        $this->assertSame('pkg-gold-20', $state['profiles'][0]['name']);
        $this->assertSame('20M/20M', $state['profiles'][0]['rate-limit']);
        $this->assertCount(1, $state['secrets']);
        $secret = $state['secrets'][0];
        $this->assertSame($c->username, $secret['name']);
        $this->assertSame($c->pppoe_password, $secret['password']);
        $this->assertSame('pppoe', $secret['service']);
        $this->assertSame('no', $secret['disabled']);
        $this->assertSame('10.5.5.5', $secret['remote-address']);

        // second sync updates in place (no duplicates) and can change the disabled flag
        $c->update(['status' => 'expired', 'pppoe_password' => 'newpw']);
        $this->assertTrue($svc->sync($c->fresh())['ok']);
        $state = $this->dump();
        $this->assertCount(1, $state['secrets']);
        $this->assertCount(1, $state['profiles']);
        $this->assertSame('yes', $state['secrets'][0]['disabled']);
        $this->assertSame('newpw', $state['secrets'][0]['password']);
    }

    public function test_kick_remove_and_online_sync_over_tcp(): void
    {
        $this->realRouter();
        $svc = app(MikrotikService::class);
        $c = $this->customer(null, null, ['username' => 'online1']);
        $other = $this->customer(null, null, ['is_online' => true]);
        $svc->sync($c);

        $this->assertSame(['routers' => 1, 'failed' => 0, 'online' => 1], $svc->syncOnline());
        $this->assertTrue($c->fresh()->is_online);
        $this->assertFalse($other->fresh()->is_online);

        $this->assertTrue($svc->kick($c)['ok']);
        $this->assertSame([], $this->dump()['active']);

        $this->assertTrue($svc->remove($c)['ok']);
        $this->assertSame([], $this->dump()['secrets']);
    }

    public function test_set_disabled_on_missing_secret_errors(): void
    {
        $router = $this->realRouter();
        $this->expectExceptionMessage('not found');
        app(MikrotikGateway::class)->setDisabled($router, 'ghost', true);
    }
}
