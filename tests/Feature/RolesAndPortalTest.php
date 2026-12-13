<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PortalAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class RolesAndPortalTest extends TestCase
{
    use MakesData, RefreshDatabase;

    public function test_admin_reseller_customer_helpers(): void
    {
        $a = $this->admin();
        $r = $this->reseller();
        $c = $this->customer();
        $u = $this->portalCustomer($c);

        $this->assertTrue($a->isAdmin() && $a->isStaff() && ! $a->isCustomer());
        $this->assertTrue($r->isReseller() && $r->isStaff() && ! $r->isAdmin());
        $this->assertTrue($u->isCustomer() && ! $u->isStaff());
        $this->assertSame('portal.home', $u->homeRoute());
        $this->assertSame('dashboard', $a->homeRoute());
    }

    public function test_login_routes_each_role_to_the_right_home(): void
    {
        $this->admin(['email' => 'admin@t.test']);
        $this->reseller(['email' => 'res@t.test']);
        $c = $this->customer(null, null, ['username' => 'cust1']);
        $this->portalCustomer($c);

        $this->post('/login', ['login' => 'admin@t.test', 'password' => 'secret-pass'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->post('/login', ['login' => 'res@t.test', 'password' => 'secret-pass'])->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $this->post('/login', ['login' => 'cust1', 'password' => 'secret-pass'])->assertRedirect(route('portal.home'));
    }

    public function test_customer_cannot_open_admin_panel(): void
    {
        $c = $this->customer();
        $u = $this->portalCustomer($c);
        $this->actingAs($u)->get('/admin/dashboard')->assertRedirect(route('portal.home'));
        $this->actingAs($u)->get('/admin/customers')->assertRedirect(route('portal.home'));
    }

    public function test_staff_cannot_open_customer_portal(): void
    {
        $this->actingAs($this->admin())->get('/portal')->assertRedirect(route('dashboard'));
        $this->actingAs($this->reseller())->get('/portal')->assertRedirect(route('dashboard'));
    }

    public function test_portal_shows_own_connection_only(): void
    {
        $c = $this->customer(null, null, ['username' => 'me', 'name' => 'Portal Person']);
        $other = $this->customer(null, null, ['username' => 'other', 'name' => 'Hidden Person']);
        $u = $this->portalCustomer($c);

        $this->actingAs($u)->get('/portal')->assertOk()->assertSee('Portal Person')->assertSee('me')->assertDontSee('Hidden Person');
        $this->actingAs($u)->get('/portal/password')->assertOk();
    }

    public function test_enable_portal_from_customer_page_creates_login(): void
    {
        $admin = $this->admin();
        $c = $this->customer(null, null, ['username' => 'newportal']);
        $this->actingAs($admin)->post(route('customers.portal', $c))->assertSessionHas('success');

        $user = User::query()->where('customer_id', $c->id)->where('role', User::ROLE_CUSTOMER)->first();
        $this->assertNotNull($user);
        $this->assertSame('newportal', $user->username);

        $this->actingAs($admin)->post(route('customers.portal-reset', $c))->assertSessionHas('success');
    }

    public function test_portal_account_service_is_idempotent(): void
    {
        $c = $this->customer(null, null, ['username' => 'once']);
        $svc = app(PortalAccountService::class);
        $a = $svc->ensureFor($c, 'FirstPass1!');
        $b = $svc->ensureFor($c);
        $this->assertTrue($a['created']);
        $this->assertFalse($b['created']);
        $this->assertSame($a['user']->id, $b['user']->id);
        $this->assertSame(1, User::query()->where('role', User::ROLE_CUSTOMER)->count());
    }

    public function test_admin_can_manage_reseller_users(): void
    {
        $admin = $this->admin();
        $pop = $this->pop();
        $this->actingAs($admin);
        $this->get('/admin/users')->assertOk();
        $this->post('/admin/users', [
            'name' => 'R1', 'email' => 'r1@t.test', 'role' => 'reseller', 'password' => 'password12', 'pop_ids' => [$pop->id],
        ])->assertSessionHas('success');
        $reseller = User::query()->where('email', 'r1@t.test')->firstOrFail();
        $this->assertTrue($reseller->isReseller());
        $this->assertSame($reseller->id, $pop->fresh()->sub_manager_id);

        $this->actingAs($this->reseller())->get('/admin/users')->assertForbidden();
    }

    public function test_reseller_still_blocked_from_admin_only_pages(): void
    {
        $this->actingAs($this->reseller());
        foreach (['/admin/routers', '/admin/settings', '/admin/users', '/admin/income'] as $uri) {
            $this->get($uri)->assertForbidden();
        }
    }
}
