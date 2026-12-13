<?php

namespace Tests\Feature;

use App\Models\BalanceLog;
use App\Models\BillingCycle;
use App\Services\BillingService;
use App\Services\CustomerService;
use App\Services\Mikrotik\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use MakesData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFake();
    }

    public function test_exact_payment_renews_30_days_from_future_expiry(): void
    {
        $router = $this->router();
        $c = $this->customer(null, $this->package(['price' => 500]), ['router_id' => $router->id, 'status' => 'expired', 'expire_date' => now()->subDays(3)->toDateString()]);

        $r = app(BillingService::class)->collect($c, 500, 'cash', null, $this->manager());

        $this->assertTrue($r['renewed']);
        $fresh = $c->fresh();
        $this->assertSame('active', $fresh->status);
        $this->assertTrue($fresh->is_paid);
        $this->assertSame(now()->addDays(30)->toDateString(), $fresh->expire_date->toDateString());
        $this->assertFalse(FakeGateway::$secrets[$router->id][$c->username]['disabled']);
        $this->assertSame(1, $c->payments()->count());
    }

    public function test_early_payment_extends_from_current_expiry(): void
    {
        $c = $this->customer(null, $this->package(['price' => 500]), ['expire_date' => now()->addDays(10)->toDateString()]);
        app(BillingService::class)->collect($c, 500);
        $this->assertSame(now()->addDays(40)->toDateString(), $c->fresh()->expire_date->toDateString());
    }

    public function test_multiple_cycles_and_custom_cycle_length(): void
    {
        $cycle = BillingCycle::query()->create(['name' => 'Quarter', 'days' => 90]);
        $c = $this->customer(null, $this->package(['price' => 100]), ['billing_cycle_id' => $cycle->id, 'status' => 'expired', 'expire_date' => now()->subDay()->toDateString()]);
        app(BillingService::class)->collect($c, 250); // 2 full cycles
        $this->assertSame(now()->addDays(180)->toDateString(), $c->fresh()->expire_date->toDateString());
    }

    public function test_partial_payment_does_not_renew(): void
    {
        $c = $this->customer(null, $this->package(['price' => 500]), ['status' => 'expired', 'expire_date' => now()->subDays(2)->toDateString()]);
        $r = app(BillingService::class)->collect($c, 200);
        $this->assertFalse($r['renewed']);
        $this->assertSame('expired', $c->fresh()->status);
    }

    public function test_payment_clears_due_before_renewing(): void
    {
        $c = $this->customer(null, $this->package(['price' => 500]), ['status' => 'expired', 'due_amount' => 200, 'expire_date' => now()->subDay()->toDateString()]);
        $svc = app(BillingService::class);

        $this->assertFalse($svc->collect($c, 500)['renewed']); // 500 -> 200 due + 300 left: not enough
        $this->assertEquals(0, $c->fresh()->due_amount);
        $this->assertSame('expired', $c->fresh()->status);

        $this->assertTrue($svc->collect($c->fresh(), 500)['renewed']);
        $this->assertSame('active', $c->fresh()->status);
    }

    public function test_otc_and_closed_customers_never_renew(): void
    {
        $svc = app(BillingService::class);
        $a = $this->customer(null, $this->package(['price' => 100]), ['status' => 'expired']);
        $this->assertFalse($svc->collect($a, 100, 'cash', null, null, null, true)['renewed']);
        $b = $this->customer(null, $this->package(['price' => 100]), ['status' => 'closed']);
        $this->assertFalse($svc->collect($b, 100)['renewed']);
    }

    public function test_non_positive_amount_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(BillingService::class)->collect($this->customer(), 0);
    }

    public function test_invoice_numbers_are_unique(): void
    {
        $c = $this->customer();
        $svc = app(BillingService::class);
        $a = $svc->collect($c, 10)['payment']->invoice_no;
        $b = $svc->collect($c, 10)['payment']->invoice_no;
        $this->assertNotSame($a, $b);
    }

    public function test_recharge_from_balance_deducts_pop_and_logs(): void
    {
        $by = $this->manager();
        $pop = $this->pop(['balance' => 1000]);
        $c = $this->customer($pop, $this->package(['price' => 400]), ['status' => 'expired', 'expire_date' => now()->subDay()->toDateString()]);

        app(BillingService::class)->rechargeFromBalance($c, $by);

        $this->assertEquals(600, $pop->fresh()->balance);
        $this->assertSame('active', $c->fresh()->status);
        $log = BalanceLog::query()->where('log_type', 'customer_recharge')->first();
        $this->assertEquals(-400, $log->amount);
        $this->assertEquals(600, $log->balance_after);
    }

    public function test_recharge_from_balance_fails_when_insufficient_and_changes_nothing(): void
    {
        $pop = $this->pop(['balance' => 100]);
        $c = $this->customer($pop, $this->package(['price' => 400]), ['status' => 'expired']);
        try {
            app(BillingService::class)->rechargeFromBalance($c, $this->manager());
            $this->fail('expected exception');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Insufficient', $e->getMessage());
        }
        $this->assertEquals(100, $pop->fresh()->balance);
        $this->assertSame('expired', $c->fresh()->status);
        $this->assertSame(0, BalanceLog::query()->count());
    }

    public function test_top_up_and_commission_transfer(): void
    {
        $by = $this->manager();
        $sub = $this->subManager(['commission_balance' => 300]);
        $pop = $this->pop(['sub_manager_id' => $sub->id]);
        $svc = app(BillingService::class);

        $svc->topUpPop($pop, 250, 'cash', $by);
        $this->assertEquals(250, $pop->fresh()->balance);

        $svc->transferCommission($sub, $pop, 100, null, $by);
        $this->assertEquals(350, $pop->fresh()->balance);
        $this->assertEquals(200, $sub->fresh()->commission_balance);

        $this->expectException(InvalidArgumentException::class);
        $svc->transferCommission($sub->fresh(), $pop, 500, null, $by);
    }

    public function test_admin_send_to_reseller_credits_wallet_and_pop(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller(['balance' => 50]);
        $pop = $this->pop(['sub_manager_id' => $reseller->id, 'balance' => 10]);
        $other = $this->pop(['balance' => 0]);

        $log = app(BillingService::class)->sendToReseller($reseller, $pop, 500, 'bkash TRX1', $admin);

        $this->assertSame('reseller_topup', $log->log_type);
        $this->assertEquals(500, $log->amount);
        $this->assertEquals(510, $log->balance_after);
        $this->assertSame($reseller->id, $log->user_id);
        $this->assertEquals(550, $reseller->fresh()->balance);
        $this->assertEquals(510, $pop->fresh()->balance);
        $this->assertEquals(0, $other->fresh()->balance);

        $this->expectException(InvalidArgumentException::class);
        app(BillingService::class)->sendToReseller($reseller->fresh(), $other, 10, null, $admin);
    }

    public function test_expire_overdue_disables_on_router(): void
    {
        $router = $this->router();
        $old = $this->customer(null, null, ['router_id' => $router->id, 'expire_date' => now()->subDays(2)->toDateString()]);
        app(\App\Services\MikrotikService::class)->sync($old);
        $ok = $this->customer(null, null, ['expire_date' => now()->addDay()->toDateString()]);
        $today = $this->customer(null, null, ['expire_date' => now()->toDateString()]);

        $n = app(CustomerService::class)->expireOverdue();

        $this->assertSame(1, $n);
        $this->assertSame('expired', $old->fresh()->status);
        $this->assertSame('active', $ok->fresh()->status);
        $this->assertSame('active', $today->fresh()->status);
        $this->assertTrue(FakeGateway::$secrets[$router->id][$old->username]['disabled']);
    }

    public function test_expired_customer_cannot_be_reactivated_without_payment(): void
    {
        $c = $this->customer(null, null, ['status' => 'disabled', 'expire_date' => now()->subDays(5)->toDateString()]);
        app(CustomerService::class)->changeStatus($c, 'reactivate');
        $this->assertSame('expired', $c->fresh()->status);
    }

    public function test_closed_customer_only_restorable(): void
    {
        $c = $this->customer(null, null, ['status' => 'closed']);
        $this->expectException(InvalidArgumentException::class);
        app(CustomerService::class)->changeStatus($c, 'enable');
    }
}
