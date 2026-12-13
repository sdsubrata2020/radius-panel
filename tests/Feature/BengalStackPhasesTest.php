<?php

namespace Tests\Feature;

use App\Models\ConnectionRequest;
use App\Models\ImportBatch;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\SupportTicket;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class BengalStackPhasesTest extends TestCase
{
    use MakesData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetFake();
    }

    public function test_admin_can_create_zone(): void
    {
        $admin = $this->admin();
        $pop = $this->pop();
        $this->actingAs($admin)->post('/admin/zones', ['name' => 'North Zone', 'pop_id' => $pop->id])
            ->assertRedirect();
        $this->assertDatabaseHas('zones', ['name' => 'North Zone', 'pop_id' => $pop->id]);
    }

    public function test_invoice_create(): void
    {
        $admin = $this->admin();
        $c = $this->customer();
        $this->actingAs($admin)->post('/admin/invoices', [
            'customer_id' => $c->id,
            'amount' => 500,
            'due_date' => now()->addDays(5)->toDateString(),
        ])->assertRedirect(route('invoices.index'));
        $this->assertSame(1, Invoice::query()->count());
    }

    public function test_bulk_import_commit(): void
    {
        $admin = $this->admin();
        $c = $this->customer(null, null, ['username' => 'importme', 'name' => 'Old Name']);
        $csv = "username,name,contact_no,is_vip\nimportme,New Name,01799999999,yes\n";
        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);
        $this->actingAs($admin)->post('/admin/bulk-import', ['file' => $file])->assertRedirect();
        $batch = ImportBatch::query()->first();
        $this->assertNotNull($batch);
        $this->actingAs($admin)->post('/admin/bulk-import/'.$batch->id.'/commit')->assertRedirect(route('bulk-import.index'));
        $this->assertSame('New Name', $c->fresh()->name);
        $this->assertTrue($c->fresh()->is_vip);
    }

    public function test_online_payment_assign(): void
    {
        $admin = $this->admin();
        $c = $this->customer();
        $op = OnlinePayment::query()->create(['amount' => 500, 'trx_id' => 'TX1', 'status' => 'needs_review']);
        $this->actingAs($admin)->post('/admin/online-payments/'.$op->id.'/assign', [
            'customer_id' => $c->id,
        ])->assertRedirect();
        $this->assertSame('applied', $op->fresh()->status);
        $this->assertSame($c->id, $op->fresh()->customer_id);
    }

    public function test_ticket_create(): void
    {
        $admin = $this->admin();
        $c = $this->customer();
        $this->actingAs($admin)->post('/admin/tickets', [
            'customer_id' => $c->id,
            'subject' => 'No internet',
            'body' => 'Down since morning',
        ])->assertRedirect();
        $this->assertDatabaseHas('support_tickets', ['subject' => 'No internet', 'customer_id' => $c->id]);
    }

    public function test_inventory_item_create(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/inventory/items', ['name' => 'ONU', 'sku' => 'ONU-1'])
            ->assertRedirect();
        $this->assertDatabaseHas('inventory_items', ['name' => 'ONU']);
        $item = InventoryItem::query()->first();
        $this->actingAs($admin)->post('/admin/inventory/items/'.$item->id.'/move', ['type' => 'in', 'qty' => 5])
            ->assertRedirect();
        $this->assertEquals(5, (float) $item->fresh()->stock_qty);
    }

    public function test_connection_request_public(): void
    {
        $this->post('/connection-request', [
            'name' => 'Rahim',
            'contact' => '01710000000',
            'address' => 'Dhaka',
        ])->assertRedirect();
        $this->assertDatabaseHas('connection_requests', ['name' => 'Rahim']);
    }

    public function test_report_csv_downloads(): void
    {
        $admin = $this->admin();
        $this->customer();
        $this->actingAs($admin)->get('/admin/reports/customers.csv')->assertOk()
            ->assertHeader('content-disposition');
        $this->actingAs($admin)->get('/admin/reports/finance.csv')->assertOk();
    }
}