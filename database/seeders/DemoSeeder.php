<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\BillingCycle;
use App\Models\Customer;
use App\Models\LedgerEntry;
use App\Models\Onu;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\RadiusLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Optional sample data for local tryouts only.
 * Do not run against production. Remove with: php artisan demo:purge
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $manager = User::query()->firstOrCreate(['email' => 'admin@radius.local'], ['name' => 'Administrator', 'password' => 'ChangeMe#2026', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
        $sub = User::query()->firstOrCreate(['email' => 'sub@radius.local'], ['name' => 'Demo Sub Reseller', 'password' => 'ChangeMe#2026', 'role' => User::ROLE_RESELLER, 'is_active' => true, 'commission_balance' => 500]);

        Setting::current()->update(['company_name' => 'Demo ISP', 'company_contact' => '01700000000']);

        foreach ([['Monthly', 30], ['Quarterly', 90], ['Yearly', 365]] as [$name, $days]) {
            BillingCycle::query()->firstOrCreate(['name' => $name], ['days' => $days]);
        }

        $packages = collect([['Home 5M', 500, 5], ['Home 10M', 700, 10], ['Home 20M', 1000, 20], ['Business 50M', 2500, 50]])
            ->map(fn ($p) => Package::query()->firstOrCreate(['name' => $p[0]], ['price' => $p[1], 'speed_mbps' => $p[2]]));
        Package::query()->firstOrCreate(['name' => 'Sub 10M'], ['price' => 400, 'speed_mbps' => 10, 'is_sub_package' => true]);

        $pops = collect([
            ['Zone A', $manager->id, null, 5000],
            ['Zone B', $manager->id, $sub->id, 2000],
        ])->map(function ($p) {
            $pop = Pop::query()->firstOrCreate(['name' => $p[0]], ['manager_id' => $p[1], 'sub_manager_id' => $p[2], 'balance' => $p[3], 'location' => 'Demo']);
            foreach (['North', 'South', 'Market'] as $area) {
                Area::query()->firstOrCreate(['pop_id' => $pop->id, 'name' => $area]);
            }

            return $pop;
        });

        $statuses = ['active', 'active', 'active', 'active', 'expired', 'pending', 'disabled', 'closed'];
        for ($i = 1; $i <= 40; $i++) {
            $pop = $pops[$i % 2];
            $package = $packages[$i % $packages->count()];
            $status = $statuses[$i % count($statuses)];
            $customer = Customer::query()->firstOrCreate(['username' => "demo$i"], [
                'cid' => (string) (20000 + $i), 'pppoe_password' => 'pw'.$i, 'pop_id' => $pop->id,
                'area_id' => $pop->areas()->inRandomOrder()->value('id'), 'package_id' => $package->id,
                'status' => $status, 'bill_amount' => $package->price,
                'expire_date' => $status === 'expired' ? now()->subDays($i % 10 + 1) : now()->addDays(30 - $i % 25),
                'is_paid' => $status === 'active', 'is_online' => $status === 'active' && $i % 3 === 0,
                'name' => "Demo Customer $i", 'father_name' => 'Demo Father', 'mother_name' => 'Demo Mother',
                'national_id' => (string) (1990000000 + $i), 'contact_no' => '017000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'division' => 'Dhaka', 'district' => 'Dhaka', 'upazila' => 'Demo', 'thana' => 'Demo',
                'router_id' => null, 'created_at' => now()->subDays($i * 3),
            ]);
            if ($status === 'active' && $i % 2 === 0) {
                Payment::query()->firstOrCreate(['invoice_no' => 'INV-DEMO-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)], [
                    'customer_id' => $customer->id, 'pop_id' => $pop->id, 'amount' => $package->price,
                    'type' => $i % 4 === 0 ? 'bkash' : 'cash', 'trx_id' => $i % 4 === 0 ? "TRX$i" : null,
                    'collected_by' => $manager->id, 'paid_on' => now()->subDays($i % 20),
                ]);
            }
        }

        Onu::query()->firstOrCreate(['mac' => 'AA:BB:CC:00:00:01'], ['olt_name' => 'OLT-1', 'onu_id' => '1/1/1', 'vlan' => 100, 'laser_power' => -22.5, 'polled_at' => now()]);
        LedgerEntry::query()->firstOrCreate(['type' => 'expense', 'category' => 'Bandwidth', 'entry_date' => now()->toDateString()], ['amount' => 12000, 'note' => 'Upstream bill', 'created_by' => $manager->id]);
        LedgerEntry::query()->firstOrCreate(['type' => 'income', 'category' => 'Installation', 'entry_date' => now()->toDateString()], ['amount' => 3000, 'note' => 'New connections', 'created_by' => $manager->id]);
        RadiusLog::query()->firstOrCreate(['username' => 'demo1', 'message' => 'Demo log entry'], ['level' => 'info']);
    }
}
