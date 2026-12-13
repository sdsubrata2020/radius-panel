<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LoginAttempt;
use App\Models\Pop;
use App\Models\Router;
use App\Services\Mikrotik\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class PanelWebTest extends TestCase
{
    use MakesData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFake();
    }

    // ---- auth --------------------------------------------------------

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
    }

    public function test_login_success_and_failure_are_recorded(): void
    {
        $m = $this->manager(['email' => 'a@t.test', 'password' => 'right-pass']);

        $this->post('/login', ['login' => 'a@t.test', 'password' => 'wrong'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/login', ['login' => 'a@t.test', 'password' => 'right-pass'])->assertRedirect();
        $this->assertAuthenticatedAs($m);

        $this->assertSame(1, LoginAttempt::query()->where('success', false)->count());
        $this->assertSame(1, LoginAttempt::query()->where('success', true)->count());
    }

    public function test_login_is_throttled(): void
    {
        $this->manager(['email' => 'a@t.test']);
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['login' => 'a@t.test', 'password' => 'bad']);
        }
        $this->post('/login', ['login' => 'a@t.test', 'password' => 'secret-pass']);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->manager(['email' => 'off@t.test', 'is_active' => false]);
        $this->post('/login', ['login' => 'off@t.test', 'password' => 'secret-pass']);
        $this->assertGuest();
    }

    // ---- every page renders ------------------------------------------

    public function test_every_get_page_renders_for_manager_with_data(): void
    {
        $m = $this->manager();
        $pop = $this->pop(['manager_id' => $m->id]);
        $pop->areas()->create(['name' => 'North']);
        $c = $this->customer($pop, null, ['status' => 'active']);
        $this->customer($pop, null, ['status' => 'pending']);
        $this->router(['pop_id' => $pop->id]);
        \App\Models\Onu::query()->create(['olt_name' => 'OLT1', 'customer_id' => $c->id, 'polled_at' => now()]);
        \App\Models\LedgerEntry::query()->create(['type' => 'income', 'category' => 'x', 'amount' => 5, 'entry_date' => now()]);
        \App\Models\PaymentIssue::query()->create(['type' => 'refund', 'customer_id' => $c->id, 'amount' => 5]);
        \App\Models\RadiusLog::query()->create(['username' => 'a', 'message' => 'm']);
        \App\Models\LoginAttempt::query()->create(['username' => 'a', 'success' => false]);
        app(\App\Services\BillingService::class)->collect($c, 500, 'bkash', 'TRX1', $m);
        app(\App\Services\BillingService::class)->topUpPop($pop, 100, null, $m);

        $this->actingAs($m);
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || ! str_starts_with($route->uri(), 'admin/') || in_array($route->uri(), ['admin/login', 'admin/areas'], true)) {
                continue;
            }
            $uri = str_replace(['{customer}', '{scope}'], [(string) $c->id, 'active'], $route->uri());
            if (str_contains($uri, '{')) {
                continue;
            }
            $status = $this->get('/'.$uri)->getStatusCode();
            $this->assertSame(200, $status, "GET /$uri returned $status");
            $checked++;
        }
        $this->assertGreaterThan(25, $checked);
        $this->get('/admin/customers/'.$c->id.'/edit')->assertOk();
        $this->get('/admin/areas?pop_id='.$pop->id)->assertOk()->assertJsonFragment(['name' => 'North']);
        $this->get('/admin/package-change?pop='.$pop->id)->assertOk()->assertSee($c->username);
        $this->get('/admin/support-home?type=username&value='.$c->username)->assertOk()->assertSee('Connection action');
        $this->get('/admin/bill-collection?q='.$c->username)->assertOk()->assertSee('Collect');
        foreach (['pending', 'closed', 'expired', 'deactive', 'new-join', 'online', 'offline'] as $scope) {
            $this->get("/admin/customers/$scope")->assertOk();
        }
    }

    public function test_dashboard_renders_with_no_data(): void
    {
        $this->actingAs($this->manager())->get('/admin/dashboard')->assertOk();
    }

    // ---- customers ---------------------------------------------------

    public function test_create_customer_validates_and_starts_pending(): void
    {
        $this->actingAs($this->manager());
        $pop = $this->pop();
        $pkg = $this->package();
        $router = $this->router();

        $this->post('/admin/customers', [])->assertSessionHasErrors(['username', 'pop_id', 'package_id', 'name']);
        $this->post('/admin/customers', $this->customerPayload($pop, $pkg, ['username' => 'bad name!']))->assertSessionHasErrors('username');
        $this->post('/admin/customers', $this->customerPayload($pop, $pkg, ['is_static_ip' => 1]))->assertSessionHasErrors('static_ip');

        $resp = $this->post('/admin/customers', $this->customerPayload($pop, $pkg));
        $c = Customer::query()->where('username', 'newuser')->firstOrFail();
        $resp->assertRedirect(route('customers.show', $c));
        $this->assertSame('pending', $c->status);
        $this->assertNotEmpty($c->cid);
        $this->assertEquals($pkg->price, $c->bill_amount);
        $this->assertTrue(FakeGateway::$secrets[$router->id]['newuser']['disabled']);

        $this->post('/admin/customers', $this->customerPayload($pop, $pkg))->assertSessionHasErrors('username'); // duplicate
    }

    public function test_area_must_belong_to_pop(): void
    {
        $this->actingAs($this->manager());
        $a = $this->pop();
        $b = $this->pop();
        $area = $b->areas()->create(['name' => 'Other']);
        $this->post('/admin/customers', $this->customerPayload($a, $this->package(), ['area_id' => $area->id]))->assertStatus(422);
    }

    public function test_bulk_approve_and_delete_pending(): void
    {
        $this->actingAs($this->manager());
        $router = $this->router();
        $p1 = $this->customer(null, null, ['status' => 'pending', 'expire_date' => null]);
        $p2 = $this->customer(null, null, ['status' => 'pending']);
        $active = $this->customer(null, null, ['status' => 'active']);

        $this->post('/admin/customers/bulk', ['action' => 'approve', 'ids' => [$p1->id, $active->id]])->assertSessionHas('success');
        $this->assertSame('active', $p1->fresh()->status);
        $this->assertNotNull($p1->fresh()->expire_date);
        $this->assertFalse(FakeGateway::$secrets[$router->id][$p1->username]['disabled']);

        $this->post('/admin/customers/bulk', ['action' => 'delete', 'ids' => [$p2->id, $active->id]]);
        $this->assertNull($p2->fresh());
        $this->assertNotNull($active->fresh(), 'non-pending customers are never bulk deleted');
    }

    public function test_status_recharge_resync_kick_and_delete_endpoints(): void
    {
        $m = $this->manager();
        $this->actingAs($m);
        $router = $this->router();
        $pop = $this->pop(['balance' => 2000]);
        $c = $this->customer($pop, $this->package(['price' => 500]));

        $this->post("/admin/customers/{$c->id}/status", ['action' => 'disable'])->assertSessionHas('success');
        $this->assertSame('disabled', $c->fresh()->status);
        $this->post("/admin/customers/{$c->id}/status", ['action' => 'bogus'])->assertSessionHasErrors('action');

        $this->post("/admin/customers/{$c->id}/recharge")->assertSessionHas('success');
        $this->assertSame('active', $c->fresh()->status);
        $this->assertEquals(1500, $pop->fresh()->balance);

        $this->post("/admin/customers/{$c->id}/resync")->assertSessionHas('success');
        $FakeKick = FakeGateway::$calls[$router->id] ?? [];
        $this->post("/admin/customers/{$c->id}/kick")->assertSessionHas('success');
        $this->assertContains('disconnectUser:'.$c->username, FakeGateway::$calls[$router->id]);
        $this->assertNotEmpty($FakeKick);

        $this->delete("/admin/customers/{$c->id}")->assertRedirect(route('customers.index'));
        $this->assertNull($c->fresh());
        $this->assertArrayNotHasKey($c->username, FakeGateway::$secrets[$router->id]);
    }

    public function test_router_outage_does_not_block_payment_but_warns(): void
    {
        $this->actingAs($this->manager());
        $router = $this->router();
        $c = $this->customer(null, $this->package(['price' => 500]), ['router_id' => $router->id, 'status' => 'expired']);
        FakeGateway::$failing = true;

        $this->post("/admin/bill-collection/{$c->id}", ['amount' => 500, 'type' => 'cash'])->assertSessionHas('success');

        $this->assertSame('active', $c->fresh()->status, 'payment is recorded even though MikroTik is down');
        $this->assertNotNull($c->fresh()->sync_error);
    }

    public function test_bkash_requires_trx_id(): void
    {
        $this->actingAs($this->manager());
        $c = $this->customer();
        $this->post("/admin/bill-collection/{$c->id}", ['amount' => 500, 'type' => 'bkash'])->assertSessionHasErrors('trx_id');
    }

    public function test_package_change_endpoint(): void
    {
        $this->actingAs($this->manager());
        $router = $this->router();
        $c = $this->customer();
        $new = $this->package(['name' => 'Turbo 40', 'price' => 800, 'speed_mbps' => 40]);

        $this->post('/admin/package-change', ['package_id' => $new->id, 'ids' => [$c->id], 'update_price' => 1])->assertRedirect(route('package-change'));
        $this->assertSame($new->id, $c->fresh()->package_id);
        $this->assertEquals(800, $c->fresh()->bill_amount);
        $this->assertSame('pkg-turbo-40', FakeGateway::$secrets[$router->id][$c->username]['profile']);
    }

    // ---- authorisation -----------------------------------------------

    public function test_sub_manager_only_sees_and_touches_own_pops(): void
    {
        $sub = $this->subManager();
        $mine = $this->pop(['sub_manager_id' => $sub->id]);
        $other = $this->pop();
        $own = $this->customer($mine);
        $foreign = $this->customer($other);

        $this->actingAs($sub);
        $this->get('/admin/customers')->assertOk()->assertSee($own->username)->assertDontSee($foreign->username);
        $this->get("/admin/customers/{$own->id}")->assertOk();
        $this->get("/admin/customers/{$foreign->id}")->assertForbidden();
        $this->post("/admin/customers/{$foreign->id}/status", ['action' => 'disable'])->assertForbidden();
        $this->post("/admin/customers/{$foreign->id}/recharge")->assertForbidden();
        $this->delete("/admin/customers/{$own->id}")->assertForbidden();
        $this->post('/admin/customers', $this->customerPayload($other, $this->package()))->assertForbidden();
        $this->get('/admin/pops')->assertOk()->assertSee($mine->name)->assertDontSee($other->name);
        $this->post("/admin/pops/{$other->id}/sync")->assertForbidden();
    }

    public function test_sub_manager_cannot_reach_manager_only_pages(): void
    {
        $this->actingAs($this->subManager());
        foreach (['/admin/routers', '/admin/settings', '/admin/income', '/admin/expense', '/admin/income-report', '/admin/login-attempts'] as $uri) {
            $this->get($uri)->assertForbidden();
        }
        $this->post('/admin/packages', ['name' => 'x', 'price' => 1])->assertForbidden();
        $this->post('/admin/pops', ['name' => 'x'])->assertForbidden();
        $this->post('/admin/ledger', [])->assertForbidden();
    }

    public function test_sub_manager_pages_render(): void
    {
        $sub = $this->subManager();
        $pop = $this->pop(['sub_manager_id' => $sub->id]);
        $c = $this->customer($pop);
        $this->actingAs($sub);
        foreach (['/admin/dashboard', '/admin/pops', '/admin/packages', '/admin/payment-history', '/admin/balance-log', '/admin/payment-issues', '/admin/onu-information', '/admin/support-home', "/admin/customers/{$c->id}"] as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    // ---- manager features --------------------------------------------

    public function test_router_crud_and_test_button(): void
    {
        $this->actingAs($this->manager());
        $this->post('/admin/routers', ['name' => 'Core', 'host' => '10.9.9.9', 'port' => 8728, 'username' => 'api', 'password' => 'pw'])->assertSessionHas('success');
        $r = Router::query()->firstOrFail();

        $this->post("/admin/routers/{$r->id}/test")->assertSessionHas('success');
        $this->put("/admin/routers/{$r->id}", ['name' => 'Core2', 'host' => '10.9.9.9', 'port' => 8728, 'username' => 'api', 'password' => ''])->assertSessionHas('success');
        $this->assertSame('pw', $r->fresh()->password, 'blank password keeps the stored one');
        $this->assertSame('Core2', $r->fresh()->name);

        FakeGateway::$failing = true;
        $this->post("/admin/routers/{$r->id}/test")->assertSessionHas('error');

        FakeGateway::$failing = false;
        $this->customer();
        $this->post("/admin/routers/{$r->id}/sync")->assertSessionHas('success');
        $this->post('/admin/routers/sync-online')->assertSessionHas('success');
        $this->delete("/admin/routers/{$r->id}")->assertSessionHas('success');
        $this->assertSame(0, Router::query()->count());
    }

    public function test_router_validation(): void
    {
        $this->actingAs($this->manager());
        $this->post('/admin/routers', ['name' => 'x'])->assertSessionHasErrors(['host', 'username', 'password']);
    }

    public function test_pop_package_area_onu_ledger_issue_flows(): void
    {
        $m = $this->manager();
        $this->actingAs($m);

        $this->post('/admin/pops', ['name' => 'Zone Z', 'manager_id' => $m->id])->assertSessionHas('success');
        $pop = Pop::query()->where('name', 'Zone Z')->firstOrFail();
        $this->post("/admin/pops/{$pop->id}/recharge", ['amount' => 700])->assertSessionHas('success');
        $this->assertEquals(700, $pop->fresh()->balance);
        $this->post("/admin/pops/{$pop->id}/areas", ['name' => 'Mirpur'])->assertSessionHas('success');
        $this->assertSame(1, $pop->areas()->count());
        $this->post("/admin/pops/{$pop->id}/toggle");
        $this->assertFalse($pop->fresh()->is_active);

        $reseller = $this->reseller();
        $router = $this->router(['name' => 'PkgRouter']);
        $reseller->routers()->attach($router->id);
        $this->post('/admin/packages', [
            'name' => 'P1', 'price' => 300, 'speed_mbps' => 8,
            'reseller_id' => $reseller->id,
            'router_id' => $router->id, 'mikrotik_profile' => 'Home-10M',
        ])->assertSessionHas('success');
        $pkg = \App\Models\Package::query()->where('name', 'P1')->firstOrFail();
        $this->put("/admin/packages/{$pkg->id}", [
            'name' => 'P1x', 'price' => 350, 'is_active' => 1,
            'reseller_id' => $reseller->id,
            'router_id' => $router->id, 'mikrotik_profile' => 'Home-10M',
        ])->assertSessionHas('success');
        $this->assertEquals(350, $pkg->fresh()->price);
        $this->customer($pop, $pkg);
        $this->delete("/admin/packages/{$pkg->id}")->assertSessionHas('error'); // in use
        $this->assertNotNull($pkg->fresh());

        $c = $this->customer($pop);
        $this->post('/admin/onu-information', ['olt_name' => 'OLT-9', 'username' => $c->username, 'vlan' => 10, 'laser_power' => -21.5])->assertSessionHas('success');
        $this->assertSame($c->id, \App\Models\Onu::query()->firstOrFail()->customer_id);
        $this->post('/admin/onu-information', ['olt_name' => 'OLT-9', 'username' => 'nobody'])->assertSessionHasErrors('username');

        $this->post('/admin/ledger', ['type' => 'income', 'category' => 'Fees', 'amount' => 100, 'entry_date' => now()->toDateString()])->assertSessionHas('success');
        $this->post('/admin/ledger', ['type' => 'expense', 'category' => 'Rent', 'amount' => 40, 'entry_date' => now()->toDateString()]);
        $this->get('/admin/income')->assertOk()->assertSee('Fees');
        $this->get('/admin/expense-report')->assertOk()->assertSee('Rent');

        $this->post('/admin/payment-issues', ['type' => 'refund', 'cid' => $c->cid, 'amount' => 50])->assertSessionHas('success');
        $issue = \App\Models\PaymentIssue::query()->firstOrFail();
        $this->put("/admin/payment-issues/{$issue->id}", ['status' => 'resolved'])->assertSessionHas('success');
        $this->assertSame('resolved', $issue->fresh()->status);
        $this->post('/admin/payment-issues', ['type' => 'transfer', 'cid' => $c->cid, 'amount' => 5])->assertSessionHasErrors('transfer_cid');
    }

    public function test_settings_update_and_logo_upload(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs($this->manager());
        $this->post('/admin/settings', ['company_name' => 'My ISP', 'operation_mode' => 'mikrotik', 'logo' => \Illuminate\Http\UploadedFile::fake()->image('logo.png')])->assertSessionHas('success');
        $s = \App\Models\Setting::current();
        $this->assertSame('My ISP', $s->company_name);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($s->logo_path);
        $this->post('/admin/settings', ['company_name' => ''])->assertSessionHasErrors('company_name');
    }

    public function test_support_connection_actions(): void
    {
        $this->actingAs($this->manager());
        $router = $this->router();
        $c = $this->customer();
        $this->post("/admin/support/{$c->id}/connection", ['activity_name' => 'disable', 'details' => 'abuse'])->assertSessionHas('success');
        $this->assertSame('disabled', $c->fresh()->status);
        $this->assertTrue(FakeGateway::$secrets[$router->id][$c->username]['disabled']);
        $this->post("/admin/support/{$c->id}/connection", ['activity_name' => 'kick', 'details' => 'reconnect'])->assertSessionHas('success');
        $this->post("/admin/support/{$c->id}/connection", ['activity_name' => 'disable'])->assertSessionHasErrors('details');
    }

    public function test_scheduler_commands_are_registered_and_run(): void
    {
        $this->router();
        $c = $this->customer(null, null, ['expire_date' => now()->subDays(3)->toDateString()]);
        $this->artisan('customers:expire')->assertSuccessful();
        $this->assertSame('expired', $c->fresh()->status);
        $this->artisan('mikrotik:sync-online')->assertSuccessful();
        $this->assertArrayHasKey('customers:expire', \Illuminate\Support\Facades\Artisan::all());
    }
}
