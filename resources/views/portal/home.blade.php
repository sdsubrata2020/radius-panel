@extends('layouts.portal')
@section('title', 'My connection')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
        <div class="text-muted small">Status</div>
        <span class="badge text-bg-{{ $customer->status_badge }} fs-6">{{ ucfirst($customer->status) }}</span>
        @if($customer->is_online)<span class="badge text-bg-success">Online</span>@endif
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
        <div class="text-muted small">Expires</div>
        <div class="fs-5 fw-semibold">{{ $customer->expire_date?->format('d M Y') ?? '-' }}</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
        <div class="text-muted small">Package</div>
        <div class="fs-6 fw-semibold">{{ $customer->package?->name ?? '-' }}</div>
    </div></div></div>
    <div class="col-6 col-md-3"><div class="card shadow-sm h-100"><div class="card-body">
        <div class="text-muted small">Due</div>
        <div class="fs-5 fw-semibold {{ $customer->due_amount > 0 ? 'text-danger' : '' }}">{{ number_format((float) $customer->due_amount, 2) }}</div>
    </div></div></div>
</div>

<div class="card shadow-sm mb-3"><div class="card-header">Account</div>
    <table class="table table-sm mb-0"><tbody>
        <tr><th style="width:40%">Username</th><td>{{ $customer->username }}</td></tr>
        <tr><th>CID</th><td>{{ $customer->cid }}</td></tr>
        <tr><th>Name</th><td>{{ $customer->name }}</td></tr>
        <tr><th>Contact</th><td>{{ $customer->contact_no }}</td></tr>
        <tr><th>POP / Area</th><td>{{ $customer->pop?->name }} {{ $customer->area ? '/ '.$customer->area->name : '' }}</td></tr>
        <tr><th>Bill amount</th><td>{{ number_format((float) $customer->bill_amount, 2) }}</td></tr>
        <tr><th>Billing cycle</th><td>{{ $customer->billingCycle?->name ?? 'Default (30 days)' }}</td></tr>
    </tbody></table>
</div>

<div class="card shadow-sm"><div class="card-header">Recent payments</div>
    <div class="table-responsive"><table class="table table-sm mb-0 stack-mobile">
        <thead><tr><th>Invoice</th><th>Date</th><th>Type</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse($payments as $p)
            <tr><td>{{ $p->invoice_no }}</td><td>{{ $p->paid_on->format('d M Y') }}</td><td>{{ ucfirst($p->type) }}</td><td class="text-end">{{ number_format((float) $p->amount, 2) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted">No payments yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<p class="text-muted small mt-3 mb-0">To pay or renew, contact your ISP / reseller. Online status updates when your connection is active.</p>
@endsection
