<?php

namespace App\Services\Mikrotik;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;

class RouterOsGateway implements MikrotikGateway
{
    /** @var array<int,RouterOsClient> */
    private array $clients = [];

    public function __construct(private int $timeout = 5)
    {
    }

    public static function profileName(Package $package): string
    {
        return $package->mikrotikProfileName();
    }

    public function test(Router $router): array
    {
        $api = $this->client($router);
        $res = $api->command('/system/resource/print');
        $identity = $api->command('/system/identity/print');

        return [
            'identity' => $identity[0]['name'] ?? '',
            'version' => $res[0]['version'] ?? '',
            'uptime' => $res[0]['uptime'] ?? '',
        ];
    }

    public function listProfiles(Router $router): array
    {
        $rows = $this->client($router)->command('/ppp/profile/print', ['.proplist' => 'name,rate-limit']);
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '' || $name === 'default' || $name === 'default-encryption') {
                continue; // skip built-ins in the package picker
            }
            $out[] = ['name' => $name, 'rate_limit' => $row['rate-limit'] ?? null];
        }
        usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    public function ensureProfile(Router $router, Package $package): void
    {
        $api = $this->client($router);
        $name = self::profileName($package);
        $rate = $package->speed_mbps ? $package->speed_mbps.'M/'.$package->speed_mbps.'M' : null;
        $found = $api->command('/ppp/profile/print', ['.proplist' => '.id'], ['?name='.$name]);
        if ($found === []) {
            $api->command('/ppp/profile/add', ['name' => $name, 'rate-limit' => $rate]);
        } else {
            $api->command('/ppp/profile/set', ['.id' => $found[0]['.id'], 'rate-limit' => $rate ?? '']);
        }
    }

    public function upsertSecret(Router $router, Customer $customer, bool $disabled): void
    {
        $this->ensureProfile($router, $customer->package);
        $api = $this->client($router);
        $attrs = [
            'name' => $customer->username,
            'password' => $customer->pppoe_password,
            'service' => 'pppoe',
            'profile' => self::profileName($customer->package),
            'comment' => 'CID '.$customer->cid.' - '.$customer->name,
            'disabled' => $disabled,
        ];
        if ($customer->is_static_ip && $customer->static_ip) {
            $attrs['remote-address'] = $customer->static_ip;
        }
        $found = $api->command('/ppp/secret/print', ['.proplist' => '.id'], ['?name='.$customer->username]);
        if ($found === []) {
            $api->command('/ppp/secret/add', $attrs);
        } else {
            unset($attrs['name']);
            $attrs['.id'] = $found[0]['.id'];
            $api->command('/ppp/secret/set', $attrs);
        }
    }

    public function setDisabled(Router $router, string $username, bool $disabled): void
    {
        $api = $this->client($router);
        $found = $api->command('/ppp/secret/print', ['.proplist' => '.id'], ['?name='.$username]);
        if ($found === []) {
            throw new RouterOsException("PPP secret '$username' not found on router");
        }
        $api->command('/ppp/secret/set', ['.id' => $found[0]['.id'], 'disabled' => $disabled]);
    }

    public function removeSecret(Router $router, string $username): void
    {
        $api = $this->client($router);
        $found = $api->command('/ppp/secret/print', ['.proplist' => '.id'], ['?name='.$username]);
        foreach ($found as $row) {
            $api->command('/ppp/secret/remove', ['.id' => $row['.id']]);
        }
    }

    public function disconnectUser(Router $router, string $username): void
    {
        $api = $this->client($router);
        $found = $api->command('/ppp/active/print', ['.proplist' => '.id'], ['?name='.$username]);
        foreach ($found as $row) {
            $api->command('/ppp/active/remove', ['.id' => $row['.id']]);
        }
    }

    public function listSecretNames(Router $router): array
    {
        $rows = $this->client($router)->command('/ppp/secret/print', ['.proplist' => 'name']);

        return array_values(array_filter(array_map(fn ($r) => $r['name'] ?? null, $rows)));
    }

    public function activeSessions(Router $router): array
    {
        // Full print (no .proplist) so bytes-in/out appear when the ROS version provides them.
        $rows = $this->client($router)->command('/ppp/active/print');

        return array_map(fn ($r) => $this->mapActiveRow($r), $rows);
    }

    public function liveCustomerSession(Router $router, string $username): array
    {
        $api = $this->client($router);
        $rows = $api->command('/ppp/active/print', [], ['?name='.$username]);
        if ($rows === []) {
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

        $session = $this->mapActiveRow($rows[0]);
        $iface = $this->resolvePppInterface($api, $username, $session['service'] ?? null);
        $bytesIn = $session['bytes_in'];
        $bytesOut = $session['bytes_out'];
        $rxBps = null;
        $txBps = null;

        if ($iface) {
            $counters = $this->interfaceCounters($api, $iface);
            if ($counters) {
                // Interface tx = to customer (download); rx = from customer (upload).
                $bytesIn = $counters['tx_byte'];
                $bytesOut = $counters['rx_byte'];
            }
            $rate = $this->monitorOnce($api, $iface);
            if ($rate) {
                $rxBps = $rate['rx_bps'];
                $txBps = $rate['tx_bps'];
            }
        }

        return [
            'online' => true,
            'name' => $session['name'],
            'address' => $session['address'],
            'caller_id' => $session['caller_id'],
            'uptime' => $session['uptime'],
            'bytes_in' => $bytesIn,
            'bytes_out' => $bytesOut,
            'rx_bps' => $rxBps,
            'tx_bps' => $txBps,
            'interface' => $iface,
        ];
    }

    /** @param  array<string,string>  $r */
    private function mapActiveRow(array $r): array
    {
        return [
            'name' => $r['name'] ?? '',
            'service' => $r['service'] ?? null,
            'address' => $r['address'] ?? null,
            'caller_id' => $r['caller-id'] ?? null,
            'uptime' => $r['uptime'] ?? null,
            'bytes_in' => isset($r['bytes-in']) ? (int) $r['bytes-in'] : (isset($r['bytes_in']) ? (int) $r['bytes_in'] : null),
            'bytes_out' => isset($r['bytes-out']) ? (int) $r['bytes-out'] : (isset($r['bytes_out']) ? (int) $r['bytes_out'] : null),
        ];
    }

    private function resolvePppInterface(RouterOsClient $api, string $username, ?string $service): ?string
    {
        $kinds = array_values(array_unique(array_filter([
            $service,
            'pppoe',
            'pptp',
            'l2tp',
            'sstp',
            'ovpn',
            'any',
        ])));
        $candidates = [];
        foreach ($kinds as $kind) {
            $candidates[] = '<'.$kind.'-'.$username.'>';
            $candidates[] = $kind.'-'.$username;
        }
        $candidates[] = '<pppoe-'.$username.'>';
        $candidates[] = 'pppoe-'.$username;

        foreach (array_unique($candidates) as $name) {
            $found = $api->command('/interface/print', ['.proplist' => 'name'], ['?name='.$name]);
            if ($found !== []) {
                return $found[0]['name'] ?? $name;
            }
        }

        // Fallback: interface name contains the username.
        $all = $api->command('/interface/print', ['.proplist' => 'name']);
        foreach ($all as $row) {
            $n = (string) ($row['name'] ?? '');
            if ($n !== '' && str_contains($n, $username)) {
                return $n;
            }
        }

        return null;
    }

    /** @return array{rx_byte:int,tx_byte:int}|null */
    private function interfaceCounters(RouterOsClient $api, string $iface): ?array
    {
        $rows = $api->command('/interface/print', ['stats' => ''], ['?name='.$iface]);
        if ($rows === []) {
            return null;
        }
        $r = $rows[0];

        return [
            'rx_byte' => (int) ($r['rx-byte'] ?? $r['rx_byte'] ?? 0),
            'tx_byte' => (int) ($r['tx-byte'] ?? $r['tx_byte'] ?? 0),
        ];
    }

    /** @return array{rx_bps:int,tx_bps:int}|null */
    private function monitorOnce(RouterOsClient $api, string $iface): ?array
    {
        $rows = $api->command('/interface/monitor-traffic', [
            'interface' => $iface,
            'once' => '',
        ]);
        if ($rows === []) {
            return null;
        }
        $r = $rows[0];

        return [
            'rx_bps' => (int) ($r['rx-bits-per-second'] ?? 0),
            'tx_bps' => (int) ($r['tx-bits-per-second'] ?? 0),
        ];
    }

    private function client(Router $router): RouterOsClient
    {
        if (isset($this->clients[$router->id]) && $this->clients[$router->id]->isConnected()) {
            return $this->clients[$router->id];
        }
        $client = new RouterOsClient($router->host, (int) ($router->port ?: ($router->use_ssl ? 8729 : 8728)), $this->timeout, (bool) $router->use_ssl);
        $client->connect($router->username, $router->password);

        return $this->clients[$router->id] = $client;
    }

    public function __destruct()
    {
        foreach ($this->clients as $client) {
            $client->disconnect();
        }
    }
}
