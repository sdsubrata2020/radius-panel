<?php

use App\Services\CustomerService;
use App\Services\InvoiceService;
use App\Services\MikrotikService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('mikrotik:sync-online', function (MikrotikService $mikrotik) {
    $r = $mikrotik->syncOnline();
    $this->info("Routers: {$r['routers']}, failed: {$r['failed']}, online users: {$r['online']}");
})->purpose('Refresh online/offline state of customers from MikroTik PPP sessions');

Artisan::command('demo:purge', function () {
    $deleted = [
        'payments' => \App\Models\Payment::query()->where('invoice_no', 'like', 'INV-DEMO-%')->delete(),
        'customers' => \App\Models\Customer::query()
            ->where(fn ($q) => $q->where('username', 'like', 'demo%')->orWhere('name', 'like', 'Demo Customer%'))
            ->delete(),
        'radius_logs' => \App\Models\RadiusLog::query()->where('username', 'like', 'demo%')->orWhere('message', 'like', 'Demo %')->delete(),
        'onus' => \App\Models\Onu::query()->where('mac', 'AA:BB:CC:00:00:01')->delete(),
        'ledger' => \App\Models\LedgerEntry::query()->whereIn('note', ['Upstream bill', 'New connections'])->delete(),
        'areas' => 0,
        'pops' => 0,
        'packages' => 0,
        'users' => 0,
    ];

    // Demo POPs (Zone A/B) only if empty after customer wipe
    $demoPops = \App\Models\Pop::query()->where('location', 'Demo')->orWhereIn('name', ['Zone A', 'Zone B'])->get();
    foreach ($demoPops as $pop) {
        if ($pop->customers()->exists()) {
            continue;
        }
        $deleted['areas'] += $pop->areas()->delete();
        $pop->delete();
        $deleted['pops']++;
    }

    $demoPkgNames = ['Home 5M', 'Home 10M', 'Home 20M', 'Business 50M', 'Sub 10M'];
    $deleted['packages'] = \App\Models\Package::query()
        ->whereIn('name', $demoPkgNames)
        ->whereDoesntHave('customers')
        ->delete();

    $deleted['users'] = \App\Models\User::query()->where('email', 'sub@radius.local')->delete();

    // Clear any leftover fake online flags so menus wait for live MikroTik sync
    \App\Models\Customer::query()->update([
        'is_online' => false,
        'session_bytes_in' => null,
        'session_bytes_out' => null,
        'session_uptime' => null,
        'session_ip' => null,
    ]);

    $settings = \App\Models\Setting::query()->first();
    if ($settings && $settings->company_name === 'Demo ISP') {
        $settings->update(['company_name' => 'Radius Panel', 'company_contact' => null]);
    }

    $this->info('Demo purge: '.json_encode($deleted));
})->purpose('Delete DemoSeeder sample data (demo* customers, Zone A/B, INV-DEMO payments)');

Artisan::command('customers:expire', function (CustomerService $customers) {
    $this->info('Expired customers: '.$customers->expireOverdue());
})->purpose('Mark overdue customers expired and disable them on MikroTik');

Artisan::command('invoices:generate', function (InvoiceService $invoices) {
    $this->info('Invoices created: '.$invoices->generateDaily());
})->purpose('Generate open invoices for customers nearing expiry');

Artisan::command('backup:run', function () {
    $dir = storage_path('app/backups');
    File::ensureDirectoryExists($dir);
    $stamp = now()->format('Y-m-d-His');
  $tables = [
    'customers' => \App\Models\Customer::query()->get()->toArray(),
    'payments' => \App\Models\Payment::query()->get()->toArray(),
    'invoices' => \App\Models\Invoice::query()->get()->toArray(),
    'settings' => \App\Models\Setting::query()->get()->toArray(),
  ];
  $jsonPath = $dir.DIRECTORY_SEPARATOR.'backup-'.$stamp.'.json';
  file_put_contents($jsonPath, json_encode($tables, JSON_PRETTY_PRINT));
  $sqlPath = $dir.DIRECTORY_SEPARATOR.'backup-'.$stamp.'.sql';
  $sql = '-- Radius Panel backup '.$stamp."\n";
  foreach (['customers', 'payments', 'invoices'] as $table) {
        $sql .= "\n-- {$table}\n";
        foreach (\Illuminate\Support\Facades\DB::table($table)->get() as $row) {
            $cols = implode('`, `', array_keys((array) $row));
            $vals = implode(', ', array_map(fn ($v) => is_null($v) ? 'NULL' : "'".addslashes((string) $v)."'", array_values((array) $row)));
            $sql .= "INSERT INTO `{$table}` (`{$cols}`) VALUES ({$vals});\n";
        }
    }
    file_put_contents($sqlPath, $sql);
    $this->info("Backup written:\n  {$jsonPath}\n  {$sqlPath}");
})->purpose('Write JSON and SQL backups to storage/app/backups');

Schedule::command('mikrotik:sync-online')->everyMinute()->withoutOverlapping();
Schedule::command('customers:expire')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('invoices:generate')->dailyAt('01:00')->withoutOverlapping();
