<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Services\Mikrotik\FakeGateway;
use App\Services\Mikrotik\RouterOsGateway;
use App\Services\MikrotikService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class PackageResellerRouterTest extends TestCase
{
    use MakesData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFake();
    }

    public function test_package_uses_custom_mikrotik_profile_name(): void
    {
        $pkg = $this->package(['name' => 'Home 10', 'mikrotik_profile' => 'Home-10M']);
        $this->assertSame('Home-10M', $pkg->mikrotikProfileName());
        $this->assertSame('Home-10M', RouterOsGateway::profileName($pkg));

        $auto = $this->package(['name' => 'Gold 20', 'mikrotik_profile' => null]);
        $this->assertSame('pkg-gold-20', $auto->mikrotikProfileName());
    }

    public function test_admin_creates_package_for_reseller_and_pushes_profile(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller();
        $router = $this->router(['name' => 'Core']);
        $reseller->routers()->attach($router->id);

        $this->actingAs($admin)->post('/admin/packages', [
            'name' => 'Biz 50',
            'price' => 2500,
            'speed_mbps' => 50,
            'mikrotik_profile' => 'Biz-50M',
            'reseller_id' => $reseller->id,
            'router_id' => $router->id,
        ])->assertSessionHas('success');

        $pkg = Package::query()->where('name', 'Biz 50')->firstOrFail();
        $this->assertSame('Biz-50M', $pkg->mikrotik_profile);
        $this->assertSame($reseller->id, $pkg->reseller_id);
        $this->assertSame($router->id, $pkg->router_id);
        $this->assertSame('50', FakeGateway::$profiles[$router->id]['Biz-50M']);
    }

    public function test_reseller_only_sees_own_and_shared_packages(): void
    {
        $mine = $this->reseller();
        $other = $this->reseller();
        $shared = $this->package(['name' => 'Shared']);
        $forMe = $this->package(['name' => 'Mine', 'reseller_id' => $mine->id]);
        $forOther = $this->package(['name' => 'Theirs', 'reseller_id' => $other->id]);

        $this->actingAs($mine)->get('/admin/packages')->assertOk()
            ->assertSee('Shared')->assertSee('Mine')->assertDontSee('Theirs');

        $visible = Package::query()->visibleTo($mine)->pluck('id')->all();
        $this->assertContains($shared->id, $visible);
        $this->assertContains($forMe->id, $visible);
        $this->assertNotContains($forOther->id, $visible);
    }

    public function test_creating_reseller_assigns_mikrotik_routers(): void
    {
        $admin = $this->admin();
        $r1 = $this->router(['name' => 'R-A']);
        $r2 = $this->router(['name' => 'R-B']);
        $pop = $this->pop();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Zone Reseller',
            'email' => 'zr@t.test',
            'role' => 'reseller',
            'password' => 'password12',
            'pop_ids' => [$pop->id],
            'router_ids' => [$r1->id, $r2->id],
        ])->assertSessionHas('success');

        $user = \App\Models\User::query()->where('email', 'zr@t.test')->firstOrFail();
        $this->assertTrue($user->isReseller());
        $this->assertEqualsCanonicalizing([$r1->id, $r2->id], $user->routers()->pluck('routers.id')->all());
        $this->assertSame($user->id, $pop->fresh()->sub_manager_id);
        $this->get('/admin/users')->assertOk()->assertSee('R-A')->assertSee('R-B');
    }

    public function test_customer_sync_prefers_reseller_assigned_router(): void
    {
        $reseller = $this->reseller();
        $pop = $this->pop(['sub_manager_id' => $reseller->id]);
        $popRouter = $this->router(['name' => 'PopRouter', 'pop_id' => $pop->id]);
        $resellerRouter = $this->router(['name' => 'ResellerCore']);
        $reseller->routers()->attach($resellerRouter->id);

        $pkg = $this->package(['name' => 'X', 'mikrotik_profile' => 'X-Prof', 'reseller_id' => $reseller->id]);
        $c = $this->customer($pop, $pkg);

        $chosen = app(MikrotikService::class)->routerFor($c);
        $this->assertSame($resellerRouter->id, $chosen->id, 'reseller MikroTik wins over generic POP router');

        app(MikrotikService::class)->sync($c);
        $this->assertArrayHasKey('X-Prof', FakeGateway::$profiles[$resellerRouter->id]);
        $this->assertSame('X-Prof', FakeGateway::$secrets[$resellerRouter->id][$c->username]['profile']);
        $this->assertArrayNotHasKey($c->username, FakeGateway::$secrets[$popRouter->id] ?? []);
    }

    public function test_package_router_overrides_when_set(): void
    {
        $reseller = $this->reseller();
        $pop = $this->pop(['sub_manager_id' => $reseller->id]);
        $resellerRouter = $this->router(['name' => 'ResR']);
        $pkgRouter = $this->router(['name' => 'PkgR']);
        $reseller->routers()->attach($resellerRouter->id);
        $pkg = $this->package(['mikrotik_profile' => 'P1', 'router_id' => $pkgRouter->id, 'reseller_id' => $reseller->id]);
        $c = $this->customer($pop, $pkg);

        $this->assertSame($pkgRouter->id, app(MikrotikService::class)->routerFor($c)->id);
    }

    public function test_profiles_endpoint_returns_dropdown_list_for_selected_router(): void
    {
        $admin = $this->admin();
        $router = $this->router();
        FakeGateway::$profiles[$router->id] = ['Home-10M' => '10', 'Biz-50M' => '50'];

        $this->actingAs($admin)->getJson(route('routers.profiles', $router))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonFragment(['name' => 'Home-10M'])
            ->assertJsonFragment(['name' => 'Biz-50M']);

        FakeGateway::$failing = true;
        $this->actingAs($admin)->getJson(route('routers.profiles', $router))
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
    }

    public function test_package_requires_reseller_router_and_profile(): void
    {
        $this->actingAs($this->admin())->post('/admin/packages', [
            'name' => 'No Cascade',
            'price' => 100,
        ])->assertSessionHasErrors(['reseller_id', 'router_id', 'mikrotik_profile']);
    }

    public function test_package_rejects_router_not_assigned_to_reseller(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller();
        $mine = $this->router(['name' => 'Mine']);
        $other = $this->router(['name' => 'Other']);
        $reseller->routers()->attach($mine->id);

        $this->actingAs($admin)->post('/admin/packages', [
            'name' => 'Wrong Router',
            'price' => 100,
            'reseller_id' => $reseller->id,
            'router_id' => $other->id,
            'mikrotik_profile' => 'Home-10M',
        ])->assertSessionHasErrors('router_id');
    }

    public function test_reseller_routers_endpoint_for_package_cascade(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller();
        $r1 = $this->router(['name' => 'R-One']);
        $r2 = $this->router(['name' => 'R-Two']);
        $reseller->routers()->attach([$r1->id, $r2->id]);

        $this->actingAs($admin)->getJson(route('users.routers', $reseller))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonFragment(['name' => 'R-One'])
            ->assertJsonFragment(['name' => 'R-Two']);

        $this->actingAs($admin)->getJson(route('users.routers', $admin))
            ->assertNotFound();
    }

    public function test_packages_page_shows_cascade_dropdown_wiring(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller(['name' => 'Zone A']);
        $router = $this->router(['name' => 'Core-MK']);
        $reseller->routers()->attach($router->id);

        $this->actingAs($admin)->get('/admin/packages')
            ->assertOk()
            ->assertSee('js-reseller', false)
            ->assertSee('js-router', false)
            ->assertSee('js-profile', false)
            ->assertSee('users', false)
            ->assertSee('Zone A')
            ->assertSee('Select reseller');
    }
}
