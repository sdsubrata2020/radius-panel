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
                <tr><th>Session IP</th><td>{{ $customer->is_online ? ($customer->session_ip ?? '—') : 'Offline' }}</td></tr>
                <tr><th>Session uptime</th><td>{{ $customer->session_uptime_label }}</td></tr>
                <tr><th>Live data use</th><td>{{ $customer->session_usage_label }}</td></tr>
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
@endsection
