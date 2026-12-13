<?php

namespace App\Services\Mikrotik;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;

/** In-memory router used by tests and demos. State lives in static arrays keyed by router id. */
class FakeGateway implements MikrotikGateway
{
    /** @var array<int,array<string,array<string,mixed>>> */
    public static array $secrets = [];

    /** @var array<int,array<string,string>> */
    public static array $profiles = [];

    /** @var array<int,array<int,string|array<string,mixed>>> usernames currently "online" */
    public static array $active = [];

    /** @var array<int,array<string,array{rx_bps:int,tx_bps:int,rx_byte?:int,tx_byte?:int}>> */
    public static array $traffic = [];

    /** @var array<int,array<int,string>> log of actions for assertions */
    public static array $calls = [];

    public static bool $failing = false;

    public static function reset(): void
    {
        self::$secrets = self::$profiles = self::$active = self::$traffic = self::$calls = [];
        self::$failing = false;
    }

    public function test(Router $router): array
    {
        $this->guard($router, 'test');

        return ['identity' => 'fake-'.$router->name, 'version' => '7.x (fake)', 'uptime' => '1d'];
    }

    public function listProfiles(Router $router): array
    {
        $this->guard($router, 'listProfiles');
        // Seed a few demo profiles so the package dropdown works before any sync.
        if (! isset(self::$profiles[$router->id])) {
            self::$profiles[$router->id] = ['Home-5M' => '5', 'Home-10M' => '10', 'Home-20M' => '20', 'Biz-50M' => '50'];
        }
        $out = [];
        foreach (self::$profiles[$router->id] as $name => $speed) {
            $out[] = ['name' => $name, 'rate_limit' => $speed ? $speed.'M/'.$speed.'M' : null];
        }
        usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    public function ensureProfile(Router $router, Package $package): void
    {
        $this->guard($router, 'ensureProfile');
        self::$profiles[$router->id][RouterOsGateway::profileName($package)] = (string) $package->speed_mbps;
    }

    public function upsertSecret(Router $router, Customer $customer, bool $disabled): void
    {
        $this->guard($router, 'upsertSecret:'.$customer->username);
        $this->ensureProfile($router, $customer->package);
        self::$secrets[$router->id][$customer->username] = [
            'password' => $customer->pppoe_password,
            'profile' => RouterOsGateway::profileName($customer->package),
            'disabled' => $disabled,
            'remote-address' => $customer->is_static_ip ? $customer->static_ip : null,
        ];
    }

    public function setDisabled(Router $router, string $username, bool $disabled): void
    {
        $this->guard($router, 'setDisabled:'.$username);
        if (! isset(self::$secrets[$router->id][$username])) {
            throw new RouterOsException("PPP secret '$username' not found on router");
        }
        self::$secrets[$router->id][$username]['disabled'] = $disabled;
    }

    public function removeSecret(Router $router, string $username): void
    {
        $this->guard($router, 'removeSecret:'.$username);
        unset(self::$secrets[$router->id][$username]);
    }

    public function disconnectUser(Router $router, string $username): void
    {
        $this->guard($router, 'disconnectUser:'.$username);
        self::$active[$router->id] = array_values(array_diff(self::$active[$router->id] ?? [], [$username]));
    }

    public function listSecretNames(Router $router): array
    {
        $this->guard($router, 'listSecretNames');

        return array_keys(self::$secrets[$router->id] ?? []);
    }

    public function activeSessions(Router $router): array
    {
        $this->guard($router, 'activeSessions');

        return array_map(function ($u) {
            if (is_array($u)) {
                return [
                    'name' => $u['name'] ?? '',
                    'address' => $u['address'] ?? '10.0.0.1',
                    'caller_id' => $u['caller_id'] ?? 'AA:BB:CC:DD:EE:FF',
                    'uptime' => $u['uptime'] ?? '1h',
                    'bytes_in' => isset($u['bytes_in']) ? (int) $u['bytes_in'] : 1_048_576,
                    'bytes_out' => isset($u['bytes_out']) ? (int) $u['bytes_out'] : 2_097_152,
                ];
            }

            return [
                'name' => $u,
                'address' => '10.0.0.1',
                'caller_id' => 'AA:BB:CC:DD:EE:FF',
                'uptime' => '1h',
                'bytes_in' => 1_048_576,
                'bytes_out' => 2_097_152,
            ];
        }, self::$active[$router->id] ?? []);
    }

    public function liveCustomerSession(Router $router, string $username): array
    {
        $this->guard($router, 'liveCustomerSession:'.$username);
        foreach ($this->activeSessions($router) as $s) {
            if ((string) $s['name'] === (string) $username) {
                $t = self::$traffic[$router->id][$username] ?? [
                    'rx_bps' => 2_000_000,
                    'tx_bps' => 8_000_000,
                    'rx_byte' => (int) ($s['bytes_out'] ?? 0),
                    'tx_byte' => (int) ($s['bytes_in'] ?? 0),
                ];

                return [
                    'online' => true,
                    'name' => $s['name'],
                    'address' => $s['address'],
                    'caller_id' => $s['caller_id'],
                    'uptime' => $s['uptime'],
                    'bytes_in' => (int) ($t['tx_byte'] ?? $s['bytes_in']),
                    'bytes_out' => (int) ($t['rx_byte'] ?? $s['bytes_out']),
                    'rx_bps' => (int) $t['rx_bps'],
                    'tx_bps' => (int) $t['tx_bps'],
                    'interface' => '<pppoe-'.$username.'>',
                ];
            }
        }

        return [
            'online' => false,
            'name' => $username,
            'address' => null,
            'caller_id' => null,
            'uptime' => null,
            'bytes_in' => null,
            'bytes_out' => null,
            'rx_bps' => null,
            'tx_bps' => null,
            'interface' => null,
        ];
    }

    private function guard(Router $router, string $call): void
    {
        self::$calls[$router->id][] = $call;
        if (self::$failing) {
            throw new RouterOsException('Fake router unreachable');
        }
    }
}
