<?php

namespace App\Services\Mikrotik;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;

/**
 * Operations the panel needs from a MikroTik router. Implementations:
 *  - RouterOsGateway: talks to a real router over the RouterOS API.
 *  - FakeGateway: in-memory, used by tests and the demo seeder.
 */
interface MikrotikGateway
{
    /** @return array{identity:string,version:string,uptime:string} */
    public function test(Router $router): array;

    /**
     * List PPP profiles on the router (for package dropdown).
     *
     * @return array<int,array{name:string,rate_limit:?string}>
     */
    public function listProfiles(Router $router): array;

    /** Create or update the PPP profile that carries a package's speed limit. */
    public function ensureProfile(Router $router, Package $package): void;

    /** Create or update the PPP secret for a customer (profile, password, static IP, enabled state). */
    public function upsertSecret(Router $router, Customer $customer, bool $disabled): void;

    public function setDisabled(Router $router, string $username, bool $disabled): void;

    public function removeSecret(Router $router, string $username): void;

    /** Drop the active PPP session so the customer reconnects with new settings. */
    public function disconnectUser(Router $router, string $username): void;

    /**
     * Live PPP sessions (online users + current session traffic).
     *
     * @return array<int,array{name:string,address:?string,caller_id:?string,uptime:?string,bytes_in:?int,bytes_out:?int}>
     */
    public function activeSessions(Router $router): array;

    /**
     * One customer's live session + interface counters + instantaneous bitrates.
     * On PPPoE: tx = download to customer, rx = upload from customer.
     *
     * @return array{
     *   online:bool,
     *   name:?string,
     *   address:?string,
     *   caller_id:?string,
     *   uptime:?string,
     *   bytes_in:?int,
     *   bytes_out:?int,
     *   rx_bps:?int,
     *   tx_bps:?int,
     *   interface:?string
     * }|null  null when the router call failed hard (caller handles); online=false when offline
     */
    public function liveCustomerSession(Router $router, string $username): array;

    /** @return array<int,string> */
    public function listSecretNames(Router $router): array;
}
