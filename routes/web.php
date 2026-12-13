<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ResellerFundController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\OnuController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentIssueController;
use App\Http\Controllers\PopController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RouterController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\ChatThreadController;
use App\Http\Controllers\ConflictsController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeTaskController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\FrontSettingsController;
use App\Http\Controllers\InventoryAssetController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InventoryPurchaseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NetworkEventController;
use App\Http\Controllers\NetworkMapController;
use App\Http\Controllers\OnlinePaymentController;
use App\Http\Controllers\PaymentGatewayController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SmsTemplateController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\TopologyController;
use App\Http\Controllers\ZoneController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FrontController::class, 'home'])->name('front.home');
Route::get('page/{slug}', [FrontController::class, 'page'])->name('front.page');
Route::get('connection-request', [FrontController::class, 'connectionForm'])->name('front.connection');
Route::post('connection-request', [FrontController::class, 'connectionStore'])->name('front.connection.store');

Route::post('webhooks/bkash', [PaymentWebhookController::class, 'bkash'])->name('webhooks.bkash');
Route::post('webhooks/nagad', [PaymentWebhookController::class, 'nagad'])->name('webhooks.nagad');
Route::post('webhooks/telegram', [TelegramController::class, 'webhook'])->name('webhooks.telegram');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Customer self-service portal
Route::prefix('portal')->middleware(['auth', 'customer'])->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('portal.home');
    Route::get('password', [PortalController::class, 'showPassword'])->name('portal.password');
    Route::post('password', [PortalController::class, 'updatePassword'])->name('portal.password.update');
});

// Staff admin panel (admin + reseller)
Route::prefix('admin')->middleware(['auth', 'staff'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    $scopes = 'active|deactive|expired|closed|pending|new-join|online|offline';
    Route::get('customers', [CustomerController::class, 'index'])->defaults('scope', 'all')->name('customers.index');
    Route::get('customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::get('customers/{scope}', [CustomerController::class, 'index'])->where('scope', $scopes)->name('customers.scope');
    Route::get('customer-search', [CustomerController::class, 'index'])->defaults('scope', 'search')->name('customers.search');
    Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::post('customers/bulk', [CustomerController::class, 'bulk'])->name('customers.bulk');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
    Route::get('customers/{customer}/usage-live', [CustomerController::class, 'usageLive'])->whereNumber('customer')->name('customers.usage-live');
    Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->whereNumber('customer')->name('customers.edit');
    Route::put('customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer')->name('customers.update');
    Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer')->name('customers.destroy');
    Route::post('customers/{customer}/status', [CustomerController::class, 'status'])->whereNumber('customer')->name('customers.status');
    Route::post('customers/{customer}/recharge', [CustomerController::class, 'recharge'])->whereNumber('customer')->name('customers.recharge');
    Route::post('customers/{customer}/resync', [CustomerController::class, 'resync'])->whereNumber('customer')->name('customers.resync');
    Route::post('customers/{customer}/kick', [CustomerController::class, 'kick'])->whereNumber('customer')->name('customers.kick');
    Route::post('customers/{customer}/portal', [CustomerController::class, 'enablePortal'])->whereNumber('customer')->name('customers.portal');
    Route::post('customers/{customer}/portal-reset', [CustomerController::class, 'resetPortalPassword'])->whereNumber('customer')->name('customers.portal-reset');
    Route::get('package-change', [CustomerController::class, 'packageChangeForm'])->name('package-change');
    Route::post('package-change', [CustomerController::class, 'packageChange'])->name('package-change.apply');

  Route::get('bulk-import', [BulkImportController::class, 'index'])->name('bulk-import.index');
  Route::post('bulk-import', [BulkImportController::class, 'upload'])->middleware('admin')->name('bulk-import.upload');
  Route::get('bulk-import/{batch}/preview', [BulkImportController::class, 'preview'])->middleware('admin')->name('bulk-import.preview');
  Route::post('bulk-import/{batch}/commit', [BulkImportController::class, 'commit'])->middleware('admin')->name('bulk-import.commit');

  Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
  Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
  Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
  Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');
  Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->middleware('admin')->name('invoices.void');

  Route::get('online-payments', [OnlinePaymentController::class, 'index'])->name('online-payments.index');
  Route::post('online-payments/{payment}/assign', [OnlinePaymentController::class, 'assign'])->name('online-payments.assign');
  Route::post('online-payments/{payment}/dismiss', [OnlinePaymentController::class, 'dismiss'])->name('online-payments.dismiss');

  Route::get('tickets', [SupportTicketController::class, 'index'])->name('tickets.index');
  Route::get('tickets/create', [SupportTicketController::class, 'create'])->name('tickets.create');
  Route::post('tickets', [SupportTicketController::class, 'store'])->name('tickets.store');
  Route::get('tickets/{ticket}', [SupportTicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');
  Route::post('tickets/{ticket}/replies', [SupportTicketController::class, 'reply'])->name('tickets.reply');

  Route::get('employee-tasks', [EmployeeTaskController::class, 'index'])->name('tasks.index');
  Route::post('employee-tasks', [EmployeeTaskController::class, 'store'])->name('tasks.store');
  Route::put('employee-tasks/{task}', [EmployeeTaskController::class, 'update'])->name('tasks.update');

  Route::get('chat', [ChatThreadController::class, 'index'])->name('chat.index');
  Route::get('chat/{thread}', [ChatThreadController::class, 'show'])->name('chat.show');
  Route::post('chat/{thread}/messages', [ChatThreadController::class, 'storeMessage'])->name('chat.message');

  Route::get('reports/customers.csv', [ReportController::class, 'customers'])->name('reports.customers');
  Route::get('reports/finance.csv', [ReportController::class, 'finance'])->name('reports.finance');

  Route::get('network-map', NetworkMapController::class)->name('network.map');
  Route::get('conflicts', [ConflictsController::class, 'index'])->name('conflicts.index');
  Route::post('conflicts/{customer}/push', [ConflictsController::class, 'push'])->name('conflicts.push');

  Route::get('inventory/items', [InventoryItemController::class, 'index'])->name('inventory.items.index');
  Route::post('inventory/items', [InventoryItemController::class, 'store'])->name('inventory.items.store');
  Route::get('inventory/items/{item}', [InventoryItemController::class, 'show'])->name('inventory.items.show');
  Route::post('inventory/items/{item}/move', [InventoryItemController::class, 'move'])->name('inventory.items.move');
  Route::get('inventory/purchases', [InventoryPurchaseController::class, 'index'])->name('inventory.purchases.index');
  Route::post('inventory/purchases', [InventoryPurchaseController::class, 'store'])->name('inventory.purchases.store');
  Route::get('inventory/assets', [InventoryAssetController::class, 'index'])->name('inventory.assets.index');
  Route::post('inventory/assets', [InventoryAssetController::class, 'store'])->name('inventory.assets.store');

    Route::get('pops', [PopController::class, 'index'])->name('pops.index');
    Route::post('pops', [PopController::class, 'store'])->middleware('admin')->name('pops.store');
    Route::put('pops/{pop}', [PopController::class, 'update'])->middleware('admin')->name('pops.update');
    Route::post('pops/{pop}/toggle', [PopController::class, 'toggle'])->middleware('admin')->name('pops.toggle');
    Route::post('pops/{pop}/recharge', [PopController::class, 'recharge'])->middleware('admin')->name('pops.recharge');
    Route::post('pops/{pop}/transfer', [PopController::class, 'transfer'])->name('pops.transfer');
    Route::post('pops/{pop}/sync', [PopController::class, 'sync'])->name('pops.sync');
    Route::post('pops/{pop}/areas', [PopController::class, 'storeArea'])->name('areas.store');
    Route::delete('areas/{area}', [PopController::class, 'destroyArea'])->name('areas.destroy');
    Route::get('areas', [PopController::class, 'areas'])->name('areas.index');

    Route::get('packages', [PackageController::class, 'index'])->defaults('sub', false)->name('packages.index');
    Route::get('sub-packages', [PackageController::class, 'index'])->defaults('sub', true)->name('packages.sub');
    Route::middleware('admin')->group(function () {
        Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
        Route::put('packages/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
    });

    Route::get('onu-information', [OnuController::class, 'index'])->name('onus.index');
    Route::post('onu-information', [OnuController::class, 'store'])->name('onus.store');
    Route::put('onu-information/{onu}', [OnuController::class, 'update'])->name('onus.update');
    Route::delete('onu-information/{onu}', [OnuController::class, 'destroy'])->name('onus.destroy');

    Route::get('support-home', [SupportController::class, 'index'])->name('support.home');
    Route::post('support/{customer}/connection', [SupportController::class, 'connection'])->whereNumber('customer')->name('support.connection');
    Route::get('login-attempts', [LogController::class, 'loginAttempts'])->name('logs.logins');
    Route::get('radius-logs', [LogController::class, 'radiusLogs'])->name('logs.radius');

    Route::get('bill-collection', [AccountController::class, 'billCollection'])->name('bills.index');
    Route::post('bill-collection/{customer}', [AccountController::class, 'collect'])->whereNumber('customer')->name('bills.collect');
    Route::get('payment-history', [AccountController::class, 'paymentHistory'])->name('payments.index');
    Route::get('bkash-report', [AccountController::class, 'bkashReport'])->name('payments.bkash');
    Route::get('balance-log', [AccountController::class, 'balanceLog'])->name('balance.log');
    Route::get('recharge-report', [AccountController::class, 'rechargeReport'])->name('balance.recharge');
    Route::middleware('admin')->group(function () {
        Route::get('reseller-fund', [ResellerFundController::class, 'index'])->name('reseller-fund.index');
        Route::post('reseller-fund', [ResellerFundController::class, 'store'])->name('reseller-fund.store');
    });

    Route::get('payment-issues', [PaymentIssueController::class, 'index'])->name('issues.index');
    Route::post('payment-issues', [PaymentIssueController::class, 'store'])->name('issues.store');
    Route::put('payment-issues/{issue}', [PaymentIssueController::class, 'update'])->name('issues.update');
    Route::delete('payment-issues/{issue}', [PaymentIssueController::class, 'destroy'])->name('issues.destroy');

    Route::middleware('admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::get('users/{user}/routers', [UserController::class, 'routers'])->name('users.routers');

        Route::get('income', [LedgerController::class, 'index'])->defaults('type', 'income')->name('income.index');
        Route::get('expense', [LedgerController::class, 'index'])->defaults('type', 'expense')->name('expense.index');
        Route::get('income-report', [LedgerController::class, 'report'])->defaults('type', 'income')->name('income.report');
        Route::get('expense-report', [LedgerController::class, 'report'])->defaults('type', 'expense')->name('expense.report');
        Route::post('ledger', [LedgerController::class, 'store'])->name('ledger.store');
        Route::delete('ledger/{entry}', [LedgerController::class, 'destroy'])->name('ledger.destroy');

        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');

        Route::get('zones', [ZoneController::class, 'index'])->name('zones.index');
        Route::post('zones', [ZoneController::class, 'store'])->name('zones.store');
        Route::put('zones/{zone}', [ZoneController::class, 'update'])->name('zones.update');
        Route::delete('zones/{zone}', [ZoneController::class, 'destroy'])->name('zones.destroy');
        Route::post('zones/{zone}/sub', [ZoneController::class, 'storeSub'])->name('zones.sub.store');
        Route::delete('sub-zones/{subZone}', [ZoneController::class, 'destroySub'])->name('zones.sub.destroy');

        Route::get('payment-gateways', [PaymentGatewayController::class, 'index'])->name('gateways.index');
        Route::post('payment-gateways', [PaymentGatewayController::class, 'store'])->name('gateways.store');
        Route::put('payment-gateways/{gateway}', [PaymentGatewayController::class, 'update'])->name('gateways.update');
        Route::delete('payment-gateways/{gateway}', [PaymentGatewayController::class, 'destroy'])->name('gateways.destroy');

        Route::get('sms-center', [SmsTemplateController::class, 'index'])->name('sms.index');
        Route::post('sms-center', [SmsTemplateController::class, 'store'])->name('sms.store');
        Route::delete('sms-center/{template}', [SmsTemplateController::class, 'destroy'])->name('sms.destroy');

        Route::get('telegram', [TelegramController::class, 'index'])->name('telegram.index');
        Route::post('telegram/links', [TelegramController::class, 'storeLink'])->name('telegram.links.store');

        Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');

        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');

        Route::get('leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::post('leaves', [LeaveController::class, 'store'])->name('leaves.store');
        Route::put('leaves/{leave}', [LeaveController::class, 'update'])->name('leaves.update');

        Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('payroll', [PayrollController::class, 'storeRun'])->name('payroll.store');
        Route::get('payroll/{run}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::post('payroll/{run}/items', [PayrollController::class, 'storeItem'])->name('payroll.items.store');

        Route::get('topology', [TopologyController::class, 'index'])->name('topology.index');
        Route::post('topology', [TopologyController::class, 'store'])->name('topology.store');
        Route::get('topology/{topology}/edit', [TopologyController::class, 'edit'])->name('topology.edit');
        Route::put('topology/{topology}', [TopologyController::class, 'update'])->name('topology.update');

        Route::get('network-events', [NetworkEventController::class, 'index'])->name('network.events.index');
        Route::post('network-events', [NetworkEventController::class, 'store'])->name('network.events.store');
        Route::post('network-events/{event}/resolve', [NetworkEventController::class, 'resolve'])->name('network.events.resolve');

        Route::get('front-settings', [FrontSettingsController::class, 'index'])->name('front-settings.index');
        Route::post('front-settings/pages', [FrontSettingsController::class, 'storePage'])->name('front-settings.pages.store');
        Route::post('connection-requests/{connectionRequest}/convert', [FrontSettingsController::class, 'convert'])->name('connection-requests.convert');

        Route::get('routers', [RouterController::class, 'index'])->name('routers.index');
        Route::post('routers', [RouterController::class, 'store'])->name('routers.store');
        Route::put('routers/{router}', [RouterController::class, 'update'])->name('routers.update');
        Route::delete('routers/{router}', [RouterController::class, 'destroy'])->name('routers.destroy');
            Route::post('routers/{router}/test', [RouterController::class, 'test'])->name('routers.test');
            Route::get('routers/{router}/profiles', [RouterController::class, 'profiles'])->name('routers.profiles');
            Route::post('routers/{router}/sync', [RouterController::class, 'sync'])->name('routers.sync');
            Route::post('routers/sync-online', [RouterController::class, 'syncOnline'])->name('routers.sync-online');
        });
});
