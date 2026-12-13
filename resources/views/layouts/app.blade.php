<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/panel.css') }}?v={{ @filemtime(public_path('css/panel.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $u = auth()->user();
    $menu = [
        ['label' => 'Main', 'icon' => 'grid', 'children' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard'],
            ['label' => 'Customer Search', 'route' => 'customers.search', 'match' => 'customers.search'],
            ['label' => 'Payment Issues', 'route' => 'issues.index', 'match' => 'issues.*'],
        ]],
        ['label' => 'Network', 'icon' => 'hdd-network', 'children' => array_values(array_filter([
            ['label' => 'ONU Info', 'route' => 'onus.index', 'match' => 'onus.*'],
            ['label' => 'Pops / Areas', 'route' => 'pops.index', 'match' => 'pops.*'],
            $u->isAdmin() ? ['label' => 'Zone Manager', 'route' => 'zones.index', 'match' => 'zones.*'] : null,
            $u->isAdmin() ? ['label' => 'Device Manager', 'route' => 'routers.index', 'match' => 'routers.*'] : null,
            ['label' => 'Network Map', 'route' => 'network.map', 'match' => 'network.map'],
            $u->isAdmin() ? ['label' => 'Topology', 'route' => 'topology.index', 'match' => 'topology.*'] : null,
            $u->isAdmin() ? ['label' => 'Network Events', 'route' => 'network.events.index', 'match' => 'network.events.*'] : null,
            ['label' => 'Conflicts', 'route' => 'conflicts.index', 'match' => 'conflicts.*'],
        ]))],
        ['label' => 'Operation', 'icon' => 'box-seam', 'children' => array_values(array_filter([
            ['label' => 'Packages', 'route' => 'packages.index', 'match' => 'packages.index'],
            ['label' => 'Sub Packages', 'route' => 'packages.sub', 'match' => 'packages.sub'],
            ['label' => 'Package Change', 'route' => 'package-change', 'match' => 'package-change*'],
            $u->isAdmin() ? ['label' => 'Bulk Import', 'route' => 'bulk-import.index', 'match' => 'bulk-import.*'] : null,
        ]))],
        ['label' => 'Customers', 'icon' => 'people', 'children' => [
            ['label' => 'Active Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'active'], 'url' => '/admin/customers/active'],
            ['label' => 'Add Customer', 'route' => 'customers.create', 'match' => 'customers.create'],
            ['label' => 'Close Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'closed'], 'url' => '/admin/customers/closed'],
            ['label' => 'Customers List', 'route' => 'customers.index', 'match' => 'customers.index'],
            ['label' => 'Deactivated Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'deactive'], 'url' => '/admin/customers/deactive'],
            ['label' => 'Expired Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'expired'], 'url' => '/admin/customers/expired'],
            ['label' => 'Offline Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'offline'], 'url' => '/admin/customers/offline'],
            ['label' => 'Online Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'online'], 'url' => '/admin/customers/online'],
            ['label' => 'Pending Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'pending'], 'url' => '/admin/customers/pending'],
            ['label' => 'Recent Customers', 'route' => 'customers.scope', 'params' => ['scope' => 'new-join'], 'url' => '/admin/customers/new-join'],
        ]],
        ['label' => 'Support', 'icon' => 'headset', 'children' => array_values(array_filter([
            ['label' => 'Support Home', 'route' => 'support.home', 'match' => 'support.home'],
            ['label' => 'Tickets', 'route' => 'tickets.index', 'match' => 'tickets.*'],
            ['label' => 'Technician Tasks', 'route' => 'tasks.index', 'match' => 'tasks.*'],
            ['label' => 'Live Chat', 'route' => 'chat.index', 'match' => 'chat.*'],
            $u->isAdmin() ? ['label' => 'Login Attempts', 'route' => 'logs.logins', 'match' => 'logs.logins'] : null,
            ['label' => 'Radius Logs', 'route' => 'logs.radius', 'match' => 'logs.radius'],
        ]))],
        ['label' => 'Accounting', 'icon' => 'cash-coin', 'children' => array_values(array_filter([
            ['label' => 'Bill Collection', 'route' => 'bills.index', 'match' => 'bills.*'],
            ['label' => 'Invoice Centre', 'route' => 'invoices.index', 'match' => 'invoices.*'],
            ['label' => 'Online Payments', 'route' => 'online-payments.index', 'match' => 'online-payments.*'],
            $u->isAdmin() ? ['label' => 'Payment Gateways', 'route' => 'gateways.index', 'match' => 'gateways.*'] : null,
            $u->isAdmin() ? ['label' => 'Send to Reseller', 'route' => 'reseller-fund.index', 'match' => 'reseller-fund.*'] : null,
        ]))],
        ['label' => 'Reports', 'icon' => 'bar-chart', 'children' => array_values(array_filter([
            ['label' => 'Customers CSV', 'route' => 'reports.customers', 'match' => 'reports.customers'],
            ['label' => 'Finance CSV', 'route' => 'reports.finance', 'match' => 'reports.finance'],
            ['label' => 'bKash Report', 'route' => 'payments.bkash', 'match' => 'payments.bkash'],
            ['label' => 'Payment History', 'route' => 'payments.index', 'match' => 'payments.index'],
            ['label' => 'Reseller Balance Log', 'route' => 'balance.log', 'match' => 'balance.log'],
            ['label' => 'POP Recharge Report', 'route' => 'balance.recharge', 'match' => 'balance.recharge'],
            $u->isAdmin() ? ['label' => 'View Income', 'route' => 'income.index', 'match' => 'income.index'] : null,
            $u->isAdmin() ? ['label' => 'Income Report', 'route' => 'income.report', 'match' => 'income.report'] : null,
            $u->isAdmin() ? ['label' => 'View Expense', 'route' => 'expense.index', 'match' => 'expense.index'] : null,
            $u->isAdmin() ? ['label' => 'Expense Report', 'route' => 'expense.report', 'match' => 'expense.report'] : null,
        ]))],
    ];
    if ($u->isAdmin()) {
        $menu[] = ['label' => 'Inventory', 'icon' => 'boxes', 'children' => [
            ['label' => 'Stock Items', 'route' => 'inventory.items.index', 'match' => 'inventory.items.*'],
            ['label' => 'Purchases', 'route' => 'inventory.purchases.index', 'match' => 'inventory.purchases.*'],
            ['label' => 'Assets', 'route' => 'inventory.assets.index', 'match' => 'inventory.assets.*'],
        ]];
        $menu[] = ['label' => 'Admin & HR', 'icon' => 'person-gear', 'children' => [
            ['label' => 'Users / Resellers', 'route' => 'users.index', 'match' => 'users.*'],
            ['label' => 'Employees', 'route' => 'employees.index', 'match' => 'employees.*'],
            ['label' => 'Attendance', 'route' => 'attendance.index', 'match' => 'attendance.*'],
            ['label' => 'Leave', 'route' => 'leaves.index', 'match' => 'leaves.*'],
            ['label' => 'Payroll', 'route' => 'payroll.index', 'match' => 'payroll.*'],
        ]];
        $menu[] = ['label' => 'Comms', 'icon' => 'chat-dots', 'children' => [
            ['label' => 'SMS Center', 'route' => 'sms.index', 'match' => 'sms.*'],
            ['label' => 'Telegram', 'route' => 'telegram.index', 'match' => 'telegram.*'],
        ]];
        $menu[] = ['label' => 'Settings', 'icon' => 'gear', 'children' => [
            ['label' => 'Panel Settings', 'route' => 'settings.edit', 'match' => 'settings.*'],
            ['label' => 'Front Website', 'route' => 'front-settings.index', 'match' => 'front-settings.*'],
        ]];
    }
    $setting = \App\Models\Setting::query()->first();
    $company = $setting?->company_name ?: config('app.name');
    $balance = (float) \App\Models\Pop::query()->whereIn('id', $u->allowedPopIds())->sum('balance');
    $isActive = function (array $item) {
        if (isset($item['url'])) { return request()->is(ltrim($item['url'], '/')); }
        return isset($item['match']) && request()->routeIs($item['match']);
    };
@endphp

<aside class="sidebar" id="sidebar" aria-label="Main menu">
    <a class="brand" href="{{ route('dashboard') }}">
        <span class="logo">@if($setting?->logo_path)<img src="{{ asset('storage/'.$setting->logo_path) }}" alt="">@else<i class="bi bi-wifi"></i>@endif</span>
        <span class="name" style="min-width:0">{{ $company }}<small>{{ $u->isAdmin() ? 'Admin Panel' : 'Reseller Panel' }}</small></span>
    </a>
    <nav>
        @foreach($menu as $i => $item)
            @if(isset($item['children']))
                @php $open = collect($item['children'])->contains(fn ($c) => $isActive($c)); @endphp
                <a class="nav-link group-title" data-bs-toggle="collapse" href="#m{{ $i }}" role="button" aria-expanded="{{ $open ? 'true' : 'false' }}">
                    <span><i class="bi bi-{{ $item['icon'] }} me-2"></i>{{ $item['label'] }}</span><i class="bi bi-chevron-down chev"></i>
                </a>
                <div class="collapse sub {{ $open ? 'show' : '' }}" id="m{{ $i }}">
                    @foreach($item['children'] as $child)
                        <a class="nav-link {{ $isActive($child) ? 'active' : '' }}" href="{{ route($child['route'], $child['params'] ?? []) }}">{{ $child['label'] }}</a>
                    @endforeach
                </div>
            @else
                <a class="nav-link {{ $isActive($item) ? 'active' : '' }}" href="{{ route($item['route']) }}"><span><i class="bi bi-{{ $item['icon'] }} me-2"></i>{{ $item['label'] }}</span></a>
            @endif
        @endforeach
    </nav>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<div class="content">
    <header class="topbar no-print">
        <button class="btn btn-light d-lg-none px-2" type="button" data-menu-toggle aria-label="Open menu"><i class="bi bi-list fs-4 lh-1"></i></button>
        <form action="{{ route('customers.search') }}" method="get" class="search">
            <i class="bi bi-search"></i>
            <input name="q" class="form-control form-control-sm" placeholder="Search user, name, CID, contact" value="{{ request('q') }}" aria-label="Search customers">
        </form>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="balance-chip d-none d-sm-inline-flex" title="Total POP balance"><i class="bi bi-wallet2 me-1"></i>{{ number_format($balance, 2) }}</span>
            <div class="dropdown">
                <button class="user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                    <span class="d-none d-md-block text-start lh-sm small"><strong>{{ $u->name }}</strong><br><span class="text-muted">{{ $u->roleLabel() }}</span></span>
                    <i class="bi bi-chevron-down small text-muted d-none d-md-block"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                    <li class="px-3 py-2 small"><strong>{{ $u->name }}</strong><br><span class="text-muted">{{ $u->email }}</span></li>
                    <li class="px-3 pb-2 small d-sm-none text-muted"><i class="bi bi-wallet2"></i> Balance: <strong>{{ number_format($balance, 2) }}</strong></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Logout</button></form></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="page">
        <h1 class="page-title">@yield('heading', trim($__env->yieldContent('title')))</h1>
        @foreach(['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls)
            @if(session($key))<div class="alert alert-{{ $cls }} alert-dismissible fade show" role="alert">{{ session($key) }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @endforeach
        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
    <footer class="page-footer no-print">&copy; {{ date('Y') }} {{ $company }}</footer>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/panel.js') }}?v={{ @filemtime(public_path('js/panel.js')) }}"></script>
@stack('scripts')
</body>
</html>
