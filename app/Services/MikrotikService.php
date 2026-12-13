<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Package;
use App\Models\RadiusLog;
use App\Models\Router;
use App\Services\Mikrotik\MikrotikGateway;
use Throwable;

/**
 * Applies customer state to MikroTik routers. Every method returns
 * ['ok' => bool, 'skipped' => bool, 'message' => string] and never throws:
 * a router outage must not block recording payments or status changes.
 */
class MikrotikService
{
    public function __construct(private MikrotikGateway $gateway)
    {
    }

    public function routerFor(Customer $customer): ?Router
    {
        $customer->loadMissing(['package', 'pop.subManager']);

        if ($customer->router_id) {
            $router = Router::query()->where('is_active', true)->find($customer->router_id);
            if ($router) {
                return $router;
            }
        }

        // Package's preferred router
        if ($customer->package?->router_id) {
            $router = Router::query()->where('is_active', true)->find($customer->package->router_id);
            if ($router) {
                return $router;
            }
        }

        // Reseller's assigned MikroTik(s): prefer one matching the customer's POP, else first assigned
        $reseller = $customer->pop?->subManager;
        if ($reseller) {
            $assigned = $reseller->routers()->where('routers.is_active', true)
                ->orderByRaw('pop_id = ? desc', [$customer->pop_id])
                ->orderByRaw('pop_id is null')
                ->orderBy('routers.id')
                ->first();
            if ($assigned) {
                return $assigned;
            }
        }

        return Router::query()->where('is_active', true)
            ->where(fn ($q) => $q->where('pop_id', $customer->pop_id)->orWhereNull('pop_id'))
            ->orderByRaw('pop_id is null')
            ->orderBy('id')
            ->first();
    }

    /** Push a package's PPP profile onto a router (used when admin saves a package). */
    public function syncPackageProfile(Package $package, ?Router $router = null): array
    {
        $router ??= $package->router;
        if (! $router) {
            return ['ok' => true, 'skipped' => true, 'message' => 'No router selected for this package; profile will be created on first customer sync.'];
        }
        try {
            $this->gateway->ensureProfile($router, $package);

            return ['ok' => true, 'skipped' => false, 'message' => 'Profile '.$package->mikrotikProfileName().' synced to '.$router->name];
        } catch (\Throwable $e) {
            return ['ok' => false, 'skipped' => false, 'message' => $e->getMessage()];
        }
    }

    /** @return array{ok:bool,message:string,profiles:array<int,array{name:string,rate_limit:?string}>} */
    public function listProfiles(Router $router): array
    {
        try {
            $profiles = $this->gateway->listProfiles($router);

            return ['ok' => true, 'message' => count($profiles).' profile(s)', 'profiles' => $profiles];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'profiles' => []];
        }
    }

    /** Push the customer's profile/password/IP and enabled flag to the router. */
    public function sync(Customer $customer): array
    {
        return $this->run($customer, 'sync', function (Router $router) use ($customer) {
            $this->gateway->upsertSecret($router, $customer->loadMissing('package'), $customer->status !== 'active');
            if ($customer->status !== 'active') {
                $this->gateway->disconnectUser($router, $customer->username);
            }
        });
    }

    public function enable(Customer $customer): array
    {
        return $this->run($customer, 'enable', fn (Router $r) => $this->gateway->upsertSecret($r, $customer->loadMissing('package'), false));
    }

    public function disable(Customer $customer): array
    {
        return $this->run($customer, 'disable', function (Router $r) use ($customer) {
            $this->gateway->upsertSecret($r, $customer->loadMissing('package'), true);
            $this->gateway->disconnectUser($r, $customer->username);
        });
    }

    public function remove(Customer $customer): array
    {
        return $this->run($customer, 'remove', function (Router $r) use ($customer) {
            $this->gateway->disconnectUser($r, $customer->username);
            $this->gateway->removeSecret($r, $customer->username);
        });
    }

    public function kick(Customer $customer): array
    {
        return $this->run($customer, 'kick', fn (Router $r) => $this->gateway->disconnectUser($r, $customer->username));
    }

    /** @return array{ok:bool,message:string,data?:array} */
    public function testRouter(Router $router): array
    {
        try {
            $info = $this->gateway->test($router);
            $router->forceFill(['last_checked_at' => now(), 'last_status' => 'ok: '.$info['identity'].' '.$info['version']])->save();

            return ['ok' => true, 'message' => 'Connected to '.$info['identity'].' (RouterOS '.$info['version'].')', 'data' => $info];
        } catch (Throwable $e) {
            $router->forceFill(['last_checked_at' => now(), 'last_status' => 'error: '.$e->getMessage()])->save();

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Refresh is_online / last_seen_at / live session usage from every active router's /ppp/active.
     *
     * @return array{routers:int,failed:int,online:int}
     */
    public function syncOnline(): array
    {
        $routers = Router::query()->where('is_active', true)->get();
        /** @var array<string,array{address:?string,uptime:?string,bytes_in:?int,bytes_out:?int}> $seen */
        $seen = [];
        $failed = 0;
        foreach ($routers as $router) {
            try {
                foreach ($this->gateway->activeSessions($router) as $s) {
                    $name = trim((string) ($s['name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $seen[$name] = [
                        'address' => $s['address'] ?? null,
                        'uptime' => $s['uptime'] ?? null,
                        'bytes_in' => $s['bytes_in'] ?? null,
                        'bytes_out' => $s['bytes_out'] ?? null,
                    ];
                }
            } catch (Throwable $e) {
                $failed++;
                $this->log($router->name, 'error', 'Online sync failed: '.$e->getMessage());
            }
        }
        if ($routers->isEmpty()) {
            return ['routers' => 0, 'failed' => 0, 'online' => 0];
        }

        $now = now();
        // PHP casts numeric string keys ("112233") to int — always stringify for SQL
        // so MariaDB does not compare username as DECIMAL (breaks peers like max@farhan12).
        foreach ($seen as $username => $session) {
            Customer::query()->where('username', (string) $username)->update([
                'is_online' => true,
                'last_seen_at' => $now,
                'session_ip' => $session['address'],
                'session_uptime' => $session['uptime'],
                'session_bytes_in' => $session['bytes_in'],
                'session_bytes_out' => $session['bytes_out'],
            ]);
        }

        // Only mark customers offline when every router answered; otherwise we can't tell.
        if ($failed === 0) {
            $names = array_map('strval', array_keys($seen));
            Customer::query()->where('is_online', true)->whereNotIn('username', $names ?: [''])->update([
                'is_online' => false,
                'session_ip' => null,
                'session_uptime' => null,
                'session_bytes_in' => null,
                'session_bytes_out' => null,
            ]);
        }

        return ['routers' => $routers->count(), 'failed' => $failed, 'online' => count($seen)];
    }

    /**
     * Pull this customer's live session + interface bitrate, update fields, store a usage sample.
     *
     * @return array{ok:bool,online:bool,skipped:bool,message:string,rx_bps:?int,tx_bps:?int}
     */
    public function syncCustomerSession(Customer $customer): array
    {
        $router = $this->routerFor($customer);
        if (! $router) {
            return ['ok' => true, 'online' => false, 'skipped' => true, 'message' => 'No active router configured.', 'rx_bps' => null, 'tx_bps' => null];
        }

        try {
            $live = $this->gateway->liveCustomerSession($router, (string) $customer->username);

            if ($live['online']) {
                $customer->forceFill([
                    'is_online' => true,
                    'last_seen_at' => now(),
                    'session_ip' => $live['address'] ?? null,
                    'session_uptime' => $live['uptime'] ?? null,
                    'session_bytes_in' => $live['bytes_in'] ?? null,
                    'session_bytes_out' => $live['bytes_out'] ?? null,
                    'sync_error' => null,
                ])->save();
            } else {
                $customer->forceFill([
                    'is_online' => false,
                    'session_ip' => null,
                    'session_uptime' => null,
                    'session_bytes_in' => null,
                    'session_bytes_out' => null,
                    'sync_error' => null,
                ])->save();
            }

            $rx = $live['rx_bps'] ?? null;
            $tx = $live['tx_bps'] ?? null;
            app(CustomerUsageService::class)->record($customer->fresh(), force: true, rxBps: $rx, txBps: $tx);

            return [
                'ok' => true,
                'online' => (bool) $live['online'],
                'skipped' => false,
                'message' => $live['online']
                    ? ($live['interface'] ? 'Live traffic from '.$live['interface'] : 'Live session refreshed.')
                    : 'Customer is offline on router.',
                'rx_bps' => $rx,
                'tx_bps' => $tx,
            ];
        } catch (Throwable $e) {
            $this->log($router->name, 'error', 'Session sync failed for '.$customer->username.': '.$e->getMessage());

            return ['ok' => false, 'online' => (bool) $customer->is_online, 'skipped' => false, 'message' => $e->getMessage(), 'rx_bps' => null, 'tx_bps' => null];
        }
    }

    /** @return array{ok:bool,names:array<int,string>,message:string} */
    public function listSecretNames(Router $router): array
    {
        try {
            return ['ok' => true, 'names' => $this->gateway->listSecretNames($router), 'message' => 'OK'];
        } catch (Throwable $e) {
            return ['ok' => false, 'names' => [], 'message' => $e->getMessage()];
        }
    }

    private function run(Customer $customer, string $action, callable $fn): array
    {
        $router = $this->routerFor($customer);
        if (! $router) {
            return ['ok' => true, 'skipped' => true, 'message' => 'No active router configured; nothing sent to MikroTik.'];
        }
        try {
            $fn($router);
            $customer->forceFill(['router_id' => $router->id, 'synced_at' => now(), 'sync_error' => null])->saveQuietly();

            return ['ok' => true, 'skipped' => false, 'message' => "MikroTik {$router->name}: $action done."];
        } catch (Throwable $e) {
            $customer->forceFill(['sync_error' => mb_substr($e->getMessage(), 0, 250)])->saveQuietly();
            $this->log($customer->username, 'error', "MikroTik $action failed on {$router->name}: ".$e->getMessage());

            return ['ok' => false, 'skipped' => false, 'message' => "MikroTik {$router->name} $action failed: ".$e->getMessage()];
        }
    }

    private function log(string $who, string $level, string $message): void
    {
        RadiusLog::query()->create(['username' => $who, 'level' => $level, 'message' => $message]);
    }
}
