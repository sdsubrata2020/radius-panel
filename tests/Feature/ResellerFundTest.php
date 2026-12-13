<?php

namespace Tests\Feature;

use App\Models\BalanceLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class ResellerFundTest extends TestCase
{
    use MakesData, RefreshDatabase;

    public function test_admin_can_send_money_and_see_report(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller(['name' => 'Zone Reseller']);
        $pop = $this->pop(['name' => 'Zone POP', 'sub_manager_id' => $reseller->id, 'balance' => 0]);

        $this->actingAs($admin)->get('/admin/reseller-fund')
            ->assertOk()
            ->assertSee('Send money to reseller')
            ->assertSee('Zone Reseller')
            ->assertSee('Reseller fund report');

        $this->actingAs($admin)->post('/admin/reseller-fund', [
            'reseller_id' => $reseller->id,
            'pop_id' => $pop->id,
            'amount' => 1250.50,
            'note' => 'Cash desk',
        ])->assertRedirect(route('reseller-fund.index'))->assertSessionHas('success');

        $this->assertEquals(1250.50, $reseller->fresh()->balance);
        $this->assertEquals(1250.50, $pop->fresh()->balance);
        $this->assertSame(1, BalanceLog::query()->where('log_type', 'reseller_topup')->count());

        $this->actingAs($admin)->get('/admin/reseller-fund?reseller_id='.$reseller->id)
            ->assertOk()
            ->assertSee('1,250.50')
            ->assertSee('Cash desk')
            ->assertSee('Zone POP');
    }

    public function test_reseller_cannot_access_fund_page(): void
    {
        $this->actingAs($this->reseller())->get('/admin/reseller-fund')->assertForbidden();
        $this->actingAs($this->reseller())->post('/admin/reseller-fund', [
            'reseller_id' => 1, 'pop_id' => 1, 'amount' => 10,
        ])->assertForbidden();
    }

    public function test_send_rejects_pop_not_owned_by_reseller(): void
    {
        $admin = $this->admin();
        $reseller = $this->reseller();
        $foreignPop = $this->pop();

        $this->actingAs($admin)->post('/admin/reseller-fund', [
            'reseller_id' => $reseller->id,
            'pop_id' => $foreignPop->id,
            'amount' => 100,
        ])->assertSessionHas('error');

        $this->assertEquals(0, $reseller->fresh()->balance);
        $this->assertSame(0, BalanceLog::query()->count());
    }
}
