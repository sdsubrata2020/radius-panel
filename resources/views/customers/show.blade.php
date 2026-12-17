@extends('layouts.app')
@section('title', 'Customer '.$customer->username)

@section('content')
<div class="d-flex flex-wrap gap-2 mb-3 no-print">
    <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i> Edit</a>

    @if($customer->status === 'pending')
        <form method="post" action="{{ route('customers.bulk') }}">@csrf<input type="hidden" name="action" value="approve"><input type="hidden" name="ids[]" value="{{ $customer->id }}"><button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Approve</button></form>
    @endif

    @if(in_array($customer->status, ['active', 'expired', 'disabled', 'deactive']))
        <form method="post" action="{{ route('customers.recharge', $customer) }}" onsubmit="return confirm('Recharge for {{ number_format((float) $customer->bill_amount, 2) }} from POP balance?')">@csrf<button class="btn btn-sm btn-success"><i class="bi bi-lightning-charge"></i> Recharge</button></form>
    @endif

    @php
        $actions = match ($customer->status) {
            'active' => ['disable' => 'Disable', 'deactivate' => 'Deactivate', 'close' => 'Close'],
            'expired' => ['disable' => 'Disable', 'close' => 'Close'],
            'disabled', 'deactive' => ['reactivate' => 'Reactivate', 'close' => 'Close'],
            'closed' => ['restore' => 'Restore'],
            default => [],
        };
    @endphp
    @foreach($actions as $act => $label)
        <form method="post" action="{{ route('customers.status', $customer) }}" onsubmit="return confirm('{{ $label }} {{ $customer->username }}?')">
            @csrf<input type="hidden" name="action" value="{{ $act }}"><button class="btn btn-sm btn-outline-{{ in_array($act, ['close', 'disable', 'deactivate']) ? 'danger' : 'secondary' }}">{{ $label }}</button>
        </form>
    @endforeach

    @if(! in_array($customer->status, ['closed', 'pending']))
        <form method="post" action="{{ route('customers.resync', $customer) }}">@csrf<button class="btn btn-sm btn-outline-info"><i class="bi bi-arrow-repeat"></i> Re-Sync MikroTik</button></form>
        <form method="post" action="{{ route('customers.kick', $customer) }}" onsubmit="return confirm('Drop the active session?')">@csrf<button class="btn btn-sm btn-outline-warning"><i class="bi bi-plug"></i> Kick session</button></form>
    @endif

    @if(auth()->user()->isAdmin())
        <form method="post" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete {{ $customer->username }} permanently (also removed from MikroTik)?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</button></form>
    @endif

    @if($portalUser)
        <form method="post" action="{{ route('customers.portal-reset', $customer) }}" onsubmit="return confirm('Reset portal password for {{ $customer->username }}?')">@csrf<button class="btn btn-sm btn-outline-dark"><i class="bi bi-key"></i> Reset portal password</button></form>
    @else
        <form method="post" action="{{ route('customers.portal', $customer) }}">@csrf<button class="btn btn-sm btn-outline-dark"><i class="bi bi-person-badge"></i> Enable customer portal</button></form>
    @endif

    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#customerUsageModal">
        <i class="bi bi-graph-up"></i> Live data graph
    </button>
</div>

@if($portalUser)
<div class="alert alert-info small no-print">Portal login: <strong>{{ $portalUser->username ?: $portalUser->email }}</strong> ({{ $portalUser->email }}) — customer signs in at <code>{{ url('/login') }}</code></div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm mb-3"><div class="card-header">Service</div>
            <table class="table table-sm mb-0"><tbody>
                <tr><th style="width:40%">CID</th><td>{{ $customer->cid }}</td></tr>
                <tr><th>User name</th><td>{{ $customer->username }}</td></tr>
                <tr><th>Status</th><td><span class="badge text-bg-{{ $customer->status_badge }}">{{ ucfirst($customer->status) }}</span> @if($customer->is_online)<span class="badge text-bg-success">Online</span>@endif</td></tr>
                <tr><th>Package</th><td>{{ $customer->package?->name }} ({{ number_format((float) $customer->bill_amount, 2) }})</td></tr>
                <tr><th>POP</th><td>{{ $customer->pop?->name ?? '—' }}</td></tr>
                <tr><th>Reseller</th><td>{{ $customer->pop?->subManager?->name ?? '—' }}</td></tr>
                <tr><th>Admin</th><td>{{ $customer->pop?->manager?->name ?? '—' }}</td></tr>
                <tr><th>Area</th><td>{{ $customer->area?->name ?? '-' }}</td></tr>
                <tr><th>VIP / Listed</th><td>@if($customer->is_vip)<span class="badge bg-warning text-dark">VIP</span>@else—@endif · {{ $customer->is_listed ? 'Listed' : 'Unlisted' }}</td></tr>
                <tr><th>Installation charge</th><td>{{ $customer->installation_charge ? number_format((float) $customer->installation_charge, 2) : '—' }}</td></tr>
                <tr><th>Zone</th><td>{{ $customer->zone?->name ?? '—' }} @if($customer->subZone)/ {{ $customer->subZone->name }}@endif</td></tr>
                <tr><th>Billing cycle</th><td>{{ $customer->billingCycle?->name ?? 'Default (30 days)' }}</td></tr>
                <tr><th>Expires</th><td>{{ $customer->expire_date?->format('d M Y') ?? '-' }}</td></tr>
                <tr><th>Due</th><td>{{ number_format((float) $customer->due_amount, 2) }}</td></tr>
                <tr><th>Static IP</th><td>{{ $customer->is_static_ip ? $customer->static_ip : 'No' }}</td></tr>
                <tr><th>MAC</th><td>{{ $customer->mac_binding ? $customer->mac : 'Not bound' }}</td></tr>
                <tr><th>Connection / Type</th><td>{{ $customer->connection_type ?? '-' }} / {{ $customer->customer_type ?? '-' }}</td></tr>
                <tr><th>Created by</th><td>{{ $customer->creator?->name ?? '-' }} on {{ $customer->created_at->format('d M Y H:i') }}</td></tr>
            </tbody></table></div>

        <div class="card shadow-sm mb-3"><div class="card-header">MikroTik</div>
            <table class="table table-sm mb-0"><tbody>
                <tr><th style="width:40%">Router</th><td>{{ $customer->router?->name ?? 'None assigned' }}</td></tr>
                <tr><th>Last synced</th><td>{{ $customer->synced_at?->diffForHumans() ?? 'Never' }}</td></tr>
                <tr><th>Last seen online</th><td>{{ $customer->last_seen_at?->diffForHumans() ?? 'Never' }}</td></tr>
                <tr><th>Session IP</th><td id="liveSessionIp">{{ $customer->is_online ? ($customer->session_ip ?? '—') : 'Offline' }}</td></tr>
                <tr><th>Session uptime</th><td id="liveSessionUptime">{{ $customer->session_uptime_label }}</td></tr>
                <tr><th>Live data use</th><td id="liveUsageLabel">{{ $customer->session_usage_label }}</td></tr>
                <tr><th>Live rate</th><td id="liveRateLabel">—</td></tr>
                <tr><th>Sync error</th><td class="{{ $customer->sync_error ? 'text-danger' : '' }}">{{ $customer->sync_error ?? 'None' }}</td></tr>
            </tbody></table></div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm mb-3"><div class="card-header">Contact &amp; Address</div>
            <table class="table table-sm mb-0"><tbody>
                <tr><th style="width:40%">Name</th><td>{{ $customer->name }}</td></tr>
                <tr><th>Father / Mother</th><td>{{ $customer->father_name }} / {{ $customer->mother_name }}</td></tr>
                <tr><th>National ID</th><td>{{ $customer->national_id }}</td></tr>
                <tr><th>Contact</th><td>{{ $customer->contact_no }} {{ $customer->other_contact ? '/ '.$customer->other_contact : '' }}</td></tr>
                <tr><th>Email</th><td>{{ $customer->email ?? '-' }}</td></tr>
                <tr><th>Address</th><td>{{ $customer->full_address ?: '-' }}</td></tr>
                <tr><th>Box</th><td>{{ $customer->box ?? '-' }}</td></tr>
                <tr><th>Remarks</th><td>{{ $customer->remarks ?? '-' }}</td></tr>
            </tbody></table></div>

        <div class="card shadow-sm mb-3"><div class="card-header">Recent payments</div>
            <table class="table table-sm mb-0"><thead><tr><th>Invoice</th><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead><tbody>
                @forelse($customer->payments as $p)
                    <tr><td>{{ $p->invoice_no }}</td><td>{{ $p->paid_on->format('d M Y') }}</td><td>{{ ucfirst($p->type) }}</td><td class="text-end">{{ number_format((float) $p->amount, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">No payments.</td></tr>
                @endforelse
            </tbody></table></div>
    </div>

    <div class="col-12">
        <div class="card shadow-sm"><div class="card-header">Activity log</div>
            <table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Activity</th><th>Remarks</th><th>By</th></tr></thead><tbody>
                @forelse($customer->activities as $a)
                    <tr><td>{{ $a->created_at->format('d M Y H:i') }}</td><td>{{ $a->activity }}</td><td>{{ $a->remarks }}</td><td>{{ $a->user?->name ?? 'system' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">No activity.</td></tr>
                @endforelse
            </tbody></table></div>
    </div>
</div>

<div class="modal fade" id="customerUsageModal" tabindex="-1" aria-labelledby="customerUsageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content customer-usage-card" id="customerUsageCard" data-live-url="{{ route('customers.usage-live', $customer) }}">
            <div class="modal-header py-2">
                <div class="min-w-0">
                    <h6 class="modal-title mb-0" id="customerUsageModalLabel">
                        Live data — {{ $customer->username }}
                        <span class="badge text-bg-{{ $customer->is_online ? 'success' : 'secondary' }} align-middle" id="usageOnlineBadge">{{ $customer->is_online ? 'Online' : 'Offline' }}</span>
                    </h6>
                    <p class="small text-muted mb-0 mt-1" id="usagePollHint">MikroTik · 1s refresh while open</p>
                </div>
                <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2 pb-3">
                <span class="small text-danger d-block text-end mb-1" id="usageSyncError" hidden></span>
                <div class="row g-2 usage-stat-row mb-2">
                    <div class="col-6 col-md-3"><div class="usage-stat"><span class="lbl">Download</span><strong id="statDown">—</strong></div></div>
                    <div class="col-6 col-md-3"><div class="usage-stat"><span class="lbl">Upload</span><strong id="statUp">—</strong></div></div>
                    <div class="col-6 col-md-3"><div class="usage-stat"><span class="lbl">↓ Mbps</span><strong id="statDownMbps">—</strong></div></div>
                    <div class="col-6 col-md-3"><div class="usage-stat"><span class="lbl">↑ Mbps</span><strong id="statUpMbps">—</strong></div></div>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <div class="usage-chart-panel usage-chart-panel--rate">
                            <span class="usage-chart-caption">Live rate (Mbps)</span>
                            <div class="usage-chart-wrap usage-chart-wrap--main"><canvas id="usageRateChart" aria-label="Live transfer rate"></canvas></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="usage-chart-panel">
                            <span class="usage-chart-caption">Session volume (MB)</span>
                            <div class="usage-chart-wrap"><canvas id="usageVolumeChart" aria-label="Session data volume"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="{{ asset('css/pages/customer-show.css') }}?v={{ @filemtime(public_path('css/pages/customer-show.css')) }}" rel="stylesheet">
@endpush

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
(function () {
    const modalEl = document.getElementById('customerUsageModal');
    const card = document.getElementById('customerUsageCard');
    if (!modalEl || !card || typeof Chart === 'undefined') return;
    const url = card.dataset.liveUrl;
    let initial = @json($usageChart);
    let volumeChart = null;
    let rateChart = null;
    let pollTimer = null;
    let ready = false;
    let polling = false;

    function lineOpts(ySuffix) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 8, font: { size: 10 } } } },
            scales: {
                x: { ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                y: { beginAtZero: true, ticks: { callback: v => v + ' ' + ySuffix } },
            },
        };
    }

    function ensureCharts() {
        if (ready) return;
        volumeChart = new Chart(document.getElementById('usageVolumeChart'), {
            type: 'line',
            data: {
                labels: initial.labels.length ? initial.labels : ['—'],
                datasets: [
                    { label: 'Download MB', data: initial.down_mb.length ? initial.down_mb : [0], borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .3, pointRadius: 2 },
                    { label: 'Upload MB', data: initial.up_mb.length ? initial.up_mb : [0], borderColor: '#059669', backgroundColor: 'rgba(5,150,105,.10)', fill: true, tension: .3, pointRadius: 2 },
                ],
            },
            options: lineOpts('MB'),
        });
        rateChart = new Chart(document.getElementById('usageRateChart'), {
            type: 'line',
            data: {
                labels: initial.labels.length ? initial.labels : ['—'],
                datasets: [
                    { label: '↓ Download Mbps', data: (initial.down_mbps || []).map(v => v == null ? 0 : v), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.15)', fill: true, tension: .25, pointRadius: 2, spanGaps: true },
                    { label: '↑ Upload Mbps', data: (initial.up_mbps || []).map(v => v == null ? 0 : v), borderColor: '#d97706', backgroundColor: 'rgba(217,119,6,.12)', fill: true, tension: .25, pointRadius: 2, spanGaps: true },
                ],
            },
            options: lineOpts('Mbps'),
        });
        ready = true;
        applyCurrent(initial.current || {});
    }

    function applyCurrent(c) {
        c = c || {};
        const badge = document.getElementById('usageOnlineBadge');
        badge.textContent = c.online ? 'Online' : 'Offline';
        badge.className = 'badge text-bg-' + (c.online ? 'success' : 'secondary') + ' ms-1';
        if (document.getElementById('liveUsageLabel')) document.getElementById('liveUsageLabel').textContent = c.usage_label || '—';
        const down = c.down_mbps != null ? c.down_mbps + ' Mbps' : '—';
        const up = c.up_mbps != null ? c.up_mbps + ' Mbps' : '—';
        if (document.getElementById('liveRateLabel')) document.getElementById('liveRateLabel').textContent = c.online ? ('↓ ' + down + ' / ↑ ' + up) : '—';
        document.getElementById('statDownMbps').textContent = c.down_mbps != null ? Number(c.down_mbps).toFixed(3) : '—';
        document.getElementById('statUpMbps').textContent = c.up_mbps != null ? Number(c.up_mbps).toFixed(3) : '—';
        if (document.getElementById('liveSessionIp')) document.getElementById('liveSessionIp').textContent = c.session_ip || '—';
        if (document.getElementById('liveSessionUptime')) document.getElementById('liveSessionUptime').textContent = c.uptime_label || '—';
        if (c.usage_label && String(c.usage_label).indexOf('/') !== -1) {
            const parts = String(c.usage_label).split('/');
            document.getElementById('statDown').textContent = parts[0].replace('↓', '').trim();
            document.getElementById('statUp').textContent = parts[1].replace('↑', '').trim();
        } else {
            document.getElementById('statDown').textContent = '—';
            document.getElementById('statUp').textContent = '—';
        }
    }

    function paint(chartData) {
        if (!ready || !chartData) return;
        const labels = chartData.labels && chartData.labels.length ? chartData.labels : ['—'];
        volumeChart.data.labels = labels;
        volumeChart.data.datasets[0].data = chartData.down_mb && chartData.down_mb.length ? chartData.down_mb : [0];
        volumeChart.data.datasets[1].data = chartData.up_mb && chartData.up_mb.length ? chartData.up_mb : [0];
        volumeChart.update('none');
        rateChart.data.labels = labels;
        rateChart.data.datasets[0].data = (chartData.down_mbps || []).map(v => v == null ? 0 : v);
        rateChart.data.datasets[1].data = (chartData.up_mbps || []).map(v => v == null ? 0 : v);
        rateChart.update('none');
        applyCurrent(chartData.current);
    }

    async function poll() {
        if (polling) return;
        polling = true;
        const errEl = document.getElementById('usageSyncError');
        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json.ok && json.message) {
                errEl.hidden = false;
                errEl.textContent = json.message;
            } else {
                errEl.hidden = true;
                errEl.textContent = '';
            }
            if (json.chart) {
                initial = json.chart;
                paint(json.chart);
            }
        } catch (e) {
            errEl.hidden = false;
            errEl.textContent = 'Live sync failed';
        } finally {
            polling = false;
        }
    }

    modalEl.addEventListener('shown.bs.modal', function () {
        ensureCharts();
        requestAnimationFrame(function () {
            volumeChart.resize();
            rateChart.resize();
        });
        poll();
        pollTimer = setInterval(poll, 1000);
    });
    modalEl.addEventListener('hidden.bs.modal', function () {
        if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
    });
})();
</script>
@endpush
