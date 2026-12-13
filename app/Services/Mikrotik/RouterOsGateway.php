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
        $rows = $this->client($router)->command('/ppp/active/print', [
            '.proplist' => 'name,address,caller-id,uptime,bytes-in,bytes-out',
        ]);

        return array_map(fn ($r) => [
            'name' => $r['name'] ?? '',
            'address' => $r['address'] ?? null,
            'caller_id' => $r['caller-id'] ?? null,
            'uptime' => $r['uptime'] ?? null,
            'bytes_in' => isset($r['bytes-in']) ? (int) $r['bytes-in'] : null,
            'bytes_out' => isset($r['bytes-out']) ? (int) $r['bytes-out'] : null,
        ], $rows);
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
