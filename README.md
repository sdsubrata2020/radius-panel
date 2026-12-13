# Radius Panel (Laravel 13)

A reseller/ISP admin panel modelled on the Yetfix Radius reseller panel (see `docs/PANEL_SPEC.md`),
with **MikroTik RouterOS API** integration: customers are pushed to MikroTik as PPPoE secrets,
enabled/disabled on payment or expiry, and online users are read back from `/ppp/active`.

## Features

- **Customers**: list/filter/search, add/edit, pending approval (bulk), status actions (disable, deactivate, close, restore),
  package change (bulk), recharge from POP balance, activity log.
- **POP / zones & areas**, **packages & sub packages** (each package maps to a MikroTik PPP profile and optional reseller/router), **billing cycles**, **ONU info**.
- **Resellers** get assigned POP(s) and MikroTik router(s); their customers sync to those routers.
- **Accounts**: bill collection (cash/bKash/Nagad/bank, clears due first, renews by cycle), payment history, bKash report,
  admin → reseller fund + report, reseller/POP balance log, POP recharge report, income/expense ledger, payment issues.
- **Support**: connection actions with remarks, login attempts, radius/MikroTik logs.
- **Roles (3 types)**:
  - `admin` — full control (POPs, packages, routers, settings, ledger, staff users).
  - `reseller` — only assigned POPs (customers, bills, support); no routers/settings/users/ledger.
  - `customer` — self-service portal (`/portal`): own connection, expiry, payments; enable from the customer page.
- **MikroTik**: router management, connection test, per-POP or default router, bulk sync, scheduled online-status refresh,
  automatic cut-off of expired customers.

## Setup

```powershell
composer install
copy .env.example .env      # then set DB_* (MariaDB/MySQL) and APP_URL
php artisan key:generate
php artisan migrate
php artisan db:seed         # creates admin@radius.local / ChangeMe#2026  -> CHANGE THIS PASSWORD
php artisan storage:link
php artisan serve --port=8088
```

Open <http://127.0.0.1:8088/admin>. Optional demo data (40 customers, POPs, packages, payments):

```powershell
php artisan db:seed --class=DemoSeeder
```

### Scheduler (required for auto-expiry and online status)

Run every minute (Windows Task Scheduler / cron):

```
php artisan schedule:run
```

| Command | When | What |
|---|---|---|
| `mikrotik:sync-online` | every minute | marks customers online/offline from `/ppp/active` |
| `customers:expire` | daily 00:05 | expires overdue customers and disables them on MikroTik |

## MikroTik setup

1. On the router: `/ip service enable api` (port 8728, or `api-ssl` 8729) and restrict it with `/ip service set api address=<panel-ip>`.
2. Create a dedicated user:
   `/user group add name=panel policy=api,read,write,policy,test` and `/user add name=panel group=panel password=...`.
3. In the panel open **MikroTik Routers -> Add router**, press **Test**.
   A router assigned to a POP serves only that POP; a router with no POP is the default for all.
4. PPPoE server must use the local PPP secrets (`/ppp secret`), not an external RADIUS, for this integration.

What the panel does on the router:

| Panel event | RouterOS action |
|---|---|
| customer created/approved/edited | `/ppp/profile` `pkg-<package>` (rate-limit `<speed>M/<speed>M`) and `/ppp/secret` upserted |
| not active (pending/expired/disabled/closed) | secret `disabled=yes` and active session removed |
| payment renews the connection | secret enabled |
| package change | secret profile changed, session dropped to apply new speed |
| customer deleted | secret and session removed |

A router outage **never blocks** panel actions: the failure is shown as a warning, stored in the customer's
`sync_error`, logged under *Radius Logs*, and can be retried with **Re-Sync** (customer) or **Sync** (POP / router).
Router passwords are encrypted at rest (needs a stable `APP_KEY`).

`.env`: `MIKROTIK_DRIVER=routeros` (default) or `fake` (in-memory simulator), `MIKROTIK_TIMEOUT=5`.

## Tests

```powershell
php artisan test
```

65 tests: RouterOS wire-protocol encoding, a **real TCP** gateway test against `scripts/mock-routeros.php`
(a small RouterOS API server), billing rules, customer lifecycle, role restrictions, and a render check of every page.
`scripts/smoke.ps1 -Password ...` logs in to a running server and requests every list page.

## Notes

- Timezone is `Asia/Dhaka`. The first-run admin password must be changed.
- Not implemented (not available/visible in the source panel): SMS gateway, bKash payment gateway callbacks, FreeRADIUS log import, OLT polling.

- The UI is fully self-hosted (Bootstrap, icons and Chart.js live in `public/vendor`), so it works without internet access. Layout/theme: `public/css/panel.css`, `public/js/panel.js`. On phones the menu is a slide-in drawer and list tables turn into cards.
