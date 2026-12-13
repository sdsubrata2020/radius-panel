@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php
    $cards = [
        ['Total Customers', $stats['total'], 'primary', 'people', route('customers.index')],
        ['Active', $stats['active'], 'success', 'check-circle', route('customers.scope', 'active')],
        ['Online', $stats['online'], 'info', 'wifi', route('customers.scope', 'online')],
        ['Offline', $stats['offline'], 'secondary', 'wifi-off', route('customers.scope', 'offline')],
        ['Expired', $stats['expired'], 'warning', 'hourglass-split', route('customers.scope', 'expired')],
        ['Pending', $stats['pending'], 'dark', 'clock-history', route('customers.scope', 'pending')],
        ['Disabled / Deactive', $stats['disabled'], 'danger', 'slash-circle', route('customers.scope', 'deactive')],
        ['Closed', $stats['closed'], 'secondary', 'x-circle', route('customers.scope', 'closed')],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach($cards as [$label, $value, $color, $icon, $url])
        <div class="col-6 col-lg-3">
            <a href="{{ $url }}" class="text-decoration-none">
                <div class="card stat-card border-0 shadow-sm h-100"><div class="card-body d-flex justify-content-between align-items-center gap-2 p-3">
                    <div><div class="text-muted small">{{ $label }}</div><div class="fs-3 fw-bold lh-1 mt-1 text-{{ $color }}">{{ number_format($value) }}</div></div>
                    <span class="icon bg-{{ $color }} bg-opacity-10 text-{{ $color }}"><i class="bi bi-{{ $icon }}"></i></span>
                </div></div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">Today collection</div><div class="fs-5">{{ number_format($todayCollection, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">Month collection</div><div class="fs-5">{{ number_format($monthCollection, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">POP Balance</div><div class="fs-5">{{ number_format($balance, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">Total Due</div><div class="fs-5 text-danger">{{ number_format($stats['due'], 2) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">Paid / Unpaid</div><div class="fs-5">{{ $stats['paid'] }} / {{ $stats['unpaid'] }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card shadow-sm h-100"><div class="card-body py-3"><div class="text-muted small">Expiring 3d</div><div class="fs-5 text-warning">{{ $expiringSoon }}</div></div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3"><div class="card-header">Collections - last 14 days</div>
            <div class="card-body"><div style="position:relative;height:260px"><canvas id="payChart"></canvas></div></div></div>
        <div class="card shadow-sm"><div class="card-header">POP-wise customers</div>
            <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile">
                <thead><tr><th>POP</th><th class="text-end">Total</th><th class="text-end">Active</th><th class="text-end">Expired</th><th class="text-end">Online</th><th class="text-end">Balance</th></tr></thead>
                <tbody>
                @forelse($popReport as $p)
                    <tr><td>{{ $p->name }}</td><td class="text-end">{{ $p->total }}</td><td class="text-end">{{ $p->active_count }}</td><td class="text-end">{{ $p->expired_count }}</td><td class="text-end">{{ $p->online_count }}</td><td class="text-end">{{ number_format((float) $p->balance, 2) }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">No POPs yet.</td></tr>
                @endforelse
                </tbody></table></div></div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm mb-3"><div class="card-header">Recent payments</div>
            <ul class="list-group list-group-flush">
                @forelse($recentPayments as $pay)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $pay->customer?->username }} <small class="text-muted">{{ $pay->invoice_no }}</small></span>
                        <strong>{{ number_format((float) $pay->amount, 2) }}</strong>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No payments yet.</li>
                @endforelse
            </ul></div>
        <div class="card shadow-sm"><div class="card-header">Event log</div>
            <ul class="list-group list-group-flush small">
                @forelse($events as $ev)
                    <li class="list-group-item">
                        <span class="badge text-bg-light border">{{ $ev->type }}</span>
                        {{ $ev->message }}
                        <div class="text-muted">{{ $ev->created_at->diffForHumans() }}@if($ev->user) · {{ $ev->user->name }}@endif</div>
                    </li>
                @empty
                    <li class="list-group-item text-muted">No events yet.</li>
                @endforelse
            </ul></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    if (window.Chart) {
        new Chart(document.getElementById('payChart'), {
            type: 'bar',
            data: { labels: @json($chart['labels']), datasets: [{ label: 'Collected', data: @json($chart['values']), backgroundColor: '#6366f1', borderRadius: 6 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
        });
    }
</script>
@endpush
