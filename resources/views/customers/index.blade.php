@extends('layouts.app')
@section('title', $title)

@section('content')
@php
    $formRoute = $scope === 'search' ? route('customers.search') : ($scope === 'all' ? route('customers.index') : route('customers.scope', $scope));
    $f = fn ($k) => $filters[$k] ?? '';
    $filterOpen = collect($filters)->filter()->isNotEmpty() || $scope === 'search';
    $showLiveUsage = in_array($scope, ['online', 'offline'], true);
@endphp

@if($showLiveUsage && isset($liveSync))
<div class="alert alert-{{ ($liveSync['failed'] ?? 0) ? 'warning' : 'info' }} py-2 small no-print">
    Live from MikroTik <code>/ppp/active</code>:
    {{ (int) ($liveSync['online'] ?? 0) }} online session(s)
    across {{ (int) ($liveSync['routers'] ?? 0) }} router(s)
    @if(($liveSync['failed'] ?? 0) > 0)
        — {{ (int) $liveSync['failed'] }} router(s) unreachable (offline list not fully updated).
    @else
        — refreshed just now.
    @endif
    <a href="{{ url()->full() }}" class="ms-2">Refresh</a>
</div>
@endif

<div class="card shadow-sm mb-3 no-print">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-funnel"></i> Filters</span>
        <a data-bs-toggle="collapse" href="#filters" class="small">Show / hide</a>
    </div>
    <div class="collapse {{ $filterOpen ? 'show' : '' }}" id="filters">
        <form method="get" action="{{ $formRoute }}" class="card-body row g-2">
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">Search (any)</label><input name="q" value="{{ $f('q') }}" class="form-control form-control-sm" placeholder="user / name / CID / contact"></div>
            @if(auth()->user()->isAdmin())
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">Admin / Reseller</label>
                <select name="manager" class="form-select form-select-sm"><option value="">All staff</option>@foreach($managers as $m)<option value="{{ $m->id }}" @selected($f('manager') == $m->id)>{{ $m->name }} ({{ $m->roleLabel() }})</option>@endforeach</select></div>
            @endif
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">POP</label>
                <select name="pop" class="form-select form-select-sm"><option value="">ALL POP</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected($f('pop') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">Area</label>
                <select name="area" class="form-select form-select-sm"><option value="">All areas</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected($f('area') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">Package</label>
                <select name="package" class="form-select form-select-sm"><option value="">All packages</option>@foreach($packages as $p)<option value="{{ $p->id }}" @selected($f('package') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">Billing Cycle</label>
                <select name="billing_cycle" class="form-select form-select-sm"><option value="">ALL Billing Cycle</option>@foreach($cycles as $c)<option value="{{ $c->id }}" @selected($f('billing_cycle') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
            @if($scope === 'search' || $scope === 'all')
            <div class="col-12 col-sm-6 col-lg-3"><label class="form-label small">User State</label>
                <select name="state" class="form-select form-select-sm"><option value="">ALL Customer Status</option>@foreach(['active' => 'Active', 'disabled' => 'Disable', 'deactive' => 'Deactive', 'expired' => 'Expired', 'pending' => 'Pending', 'closed' => 'Closed'] as $k => $v)<option value="{{ $k }}" @selected($f('state') == $k)>{{ $v }}</option>@endforeach</select></div>
            @endif
            <div class="col-6 col-lg-2"><label class="form-label small">CID</label><input name="cid" value="{{ $f('cid') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Username</label><input name="username" value="{{ $f('username') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Name</label><input name="name" value="{{ $f('name') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Building</label><input name="building" value="{{ $f('building') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Contact</label><input name="contact" value="{{ $f('contact') }}" class="form-control form-control-sm" placeholder="01234567891"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Box</label><input name="box" value="{{ $f('box') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Expire from</label><input type="date" name="expire_from" value="{{ $f('expire_from') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Expire to</label><input type="date" name="expire_to" value="{{ $f('expire_to') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Joined from</label><input type="date" name="from_date" value="{{ $f('from_date') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Joined to</label><input type="date" name="to_date" value="{{ $f('to_date') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Static IP</label><input name="static_ip" value="{{ $f('static_ip') }}" class="form-control form-control-sm"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Payment deadline (days)</label><input type="number" name="payment_deadline" value="{{ $f('payment_deadline') }}" class="form-control form-control-sm" min="0"></div>
            <div class="col-6 col-lg-2"><label class="form-label small">Sort by</label>
                <select name="sort" class="form-select form-select-sm">@foreach(['id' => 'Newest', 'cid' => 'CID', 'username' => 'User Name', 'name' => 'Name', 'expire_date' => 'Expire date'] as $k => $v)<option value="{{ $k }}" @selected(request('sort') == $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="col-12 col-lg-2 d-flex align-items-end"><div class="form-check"><input type="checkbox" class="form-check-input" name="all_static" value="1" id="allstatic" @checked($f('all_static'))><label class="form-check-label small" for="allstatic">All Static IP users</label></div></div>
            <div class="col-12"><button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Search</button> <a href="{{ $formRoute }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </form>
    </div>
</div>

@php $isPending = $scope === 'pending'; @endphp
<form method="post" action="{{ route('customers.bulk') }}" id="bulkForm">
@csrf
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Total = {{ $customers->total() }}</span>
        <span class="no-print d-flex flex-wrap gap-1">
            @if($isPending)
                <button name="action" value="approve" class="btn btn-sm btn-success" onclick="return confirm('Approve selected customers?')"><i class="bi bi-check2-all"></i> Approve selected</button>
                @if(auth()->user()->isAdmin())<button name="action" value="delete" class="btn btn-sm btn-danger" onclick="return confirm('Delete selected pending customers?')"><i class="bi bi-trash"></i> Delete selected</button>@endif
            @endif
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            <a href="{{ route('customers.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Add Customer</a>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-striped table-hover mb-0 stack-mobile nowrap">
            <thead><tr>
                @if($isPending)<th><input type="checkbox" onclick="document.querySelectorAll('.rowcheck').forEach(c => c.checked = this.checked)"></th>@endif
                <th class="hide-stack">CID</th><th>User name</th><th>Status</th><th>Expire</th><th>Bill Info</th><th>Package</th><th class="hide-stack">POP / Reseller</th><th>Name</th><th>Contact</th>
                <th class="hide-stack">Online</th>
                @if($showLiveUsage)<th>Data use</th><th class="hide-stack">IP / Uptime</th>@endif
                <th class="no-print">Action</th>
            </tr></thead>
            <tbody>
            @forelse($customers as $c)
                <tr>
                    @if($isPending)<td><input type="checkbox" class="rowcheck" name="ids[]" value="{{ $c->id }}"></td>@endif
                    <td class="hide-stack">{{ $c->cid }}</td>
                    <td><span><a href="{{ route('customers.show', $c) }}" class="fw-semibold">{{ $c->username }}</a>
                        @if($c->is_vip)<span class="badge bg-warning text-dark ms-1">VIP</span>@endif
                        @if(!$c->is_listed)<span class="badge bg-secondary ms-1">Unlisted</span>@endif <span class="text-muted small d-md-none">#{{ $c->cid }}</span> <i class="bi bi-circle-fill small d-md-none {{ $c->is_online ? 'text-success' : 'text-secondary opacity-50' }}" title="{{ $c->is_online ? 'Online' : 'Offline' }}"></i></span>@if($c->sync_error)<i class="bi bi-exclamation-circle text-danger" title="{{ $c->sync_error }}"></i>@endif</td>
                    <td><span class="badge text-bg-{{ $c->status_badge }}">{{ ucfirst($c->status) }}</span></td>
                    <td>{{ $c->expire_date?->format('d M Y') ?? '-' }}</td>
                    <td>{{ number_format((float) $c->bill_amount, 2) }} @if((float) $c->due_amount > 0)<span class="text-danger small">due {{ number_format((float) $c->due_amount, 2) }}</span>@endif <span class="badge text-bg-{{ $c->is_paid ? 'success' : 'light border' }}">{{ $c->is_paid ? 'Paid' : 'Unpaid' }}</span></td>
                    <td>{{ $c->package?->name }}</td>
                    <td class="hide-stack">{{ $c->pop?->name }}<div class="small text-muted">{{ $c->pop?->subManager?->name ?? $c->pop?->manager?->name }}</div></td>
                    <td>{{ $c->name }}</td>
                    <td>{{ $c->contact_no }}</td>
                    <td class="hide-stack">@if($c->is_online)<i class="bi bi-circle-fill text-success" title="Online"></i>@else<i class="bi bi-circle text-secondary" title="Offline"></i>@endif</td>
                    @if($showLiveUsage)
                        <td class="small text-nowrap">{{ $c->session_usage_label }}</td>
                        <td class="hide-stack small">@if($c->is_online){{ $c->session_ip ?? '—' }}<div class="text-muted">{{ $c->session_uptime_label }}</div>@else—@endif</td>
                    @endif
                    <td class="no-print text-nowrap actions">
                        <a href="{{ route('customers.show', $c) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('customers.edit', $c) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        @if(in_array($c->status, ['active', 'expired', 'disabled', 'deactive']))
                            <button type="submit" form="act-recharge-{{ $c->id }}" class="btn btn-sm btn-outline-success" title="Recharge from POP balance" onclick="return confirm('Recharge {{ $c->username }} for {{ number_format((float) $c->bill_amount, 2) }} from POP balance?')"><i class="bi bi-lightning-charge"></i></button>
                        @endif
                        @if($c->status !== 'closed' && $c->status !== 'pending')
                            <button type="submit" form="act-resync-{{ $c->id }}" class="btn btn-sm btn-outline-info" title="Re-Sync to MikroTik"><i class="bi bi-arrow-repeat"></i></button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ ($isPending ? 12 : 11) + ($showLiveUsage ? 2 : 0) }}" class="text-center text-muted py-4">No customers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())<div class="card-footer no-print">{{ $customers->links() }}</div>@endif
</div>
</form>

{{-- Per-row action forms live outside the bulk form (HTML forbids nesting). --}}
@foreach($customers as $c)
    <form method="post" action="{{ route('customers.recharge', $c) }}" id="act-recharge-{{ $c->id }}">@csrf</form>
    <form method="post" action="{{ route('customers.resync', $c) }}" id="act-resync-{{ $c->id }}">@csrf</form>
@endforeach
@endsection
