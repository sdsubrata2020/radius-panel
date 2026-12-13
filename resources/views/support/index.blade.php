@extends('layouts.app')
@section('title', 'Support Home')

@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-3"><select name="type" class="form-select form-select-sm">@foreach(['username' => 'Username', 'cid' => 'CID', 'name' => 'Name', 'contact' => 'Contact'] as $k => $v)<option value="{{ $k }}" @selected($by == $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-5"><input name="value" value="{{ $value }}" class="form-control form-control-sm" placeholder="Search value" required></div>
        <div class="col-auto"><button class="btn btn-primary btn-sm">Search</button></div>
    </form>
</div></div>

@if($value !== '' && $found->isEmpty())
    <div class="alert alert-warning">No customer found.</div>
@elseif($found->count() > 1 && ! $customer)
    <div class="card shadow-sm"><div class="list-group list-group-flush">
        @foreach($found as $f)
            <a class="list-group-item list-group-item-action" href="{{ route('support.home', ['type' => $by, 'value' => $value, 'id' => $f->id]) }}">{{ $f->username }} - {{ $f->name }} ({{ $f->cid }}) <span class="badge text-bg-{{ $f->status_badge }}">{{ $f->status }}</span></a>
        @endforeach
    </div></div>
@endif

@if($customer)
<div class="row g-3">
    <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header">Customer</div>
        <table class="table table-sm mb-0"><tbody>
            <tr><th style="width:35%">Username</th><td><a href="{{ route('customers.show', $customer) }}">{{ $customer->username }}</a> (CID {{ $customer->cid }})</td></tr>
            <tr><th>Name</th><td>{{ $customer->name }} - {{ $customer->contact_no }}</td></tr>
            <tr><th>Status</th><td><span class="badge text-bg-{{ $customer->status_badge }}">{{ ucfirst($customer->status) }}</span> @if($customer->is_online)<span class="badge text-bg-success">Online</span>@endif</td></tr>
            <tr><th>Package</th><td>{{ $customer->package?->name }}</td></tr>
            <tr><th>POP</th><td>{{ $customer->pop?->name }}</td></tr>
            <tr><th>Expires</th><td>{{ $customer->expire_date?->format('d M Y') ?? '-' }}</td></tr>
            <tr><th>Router</th><td>{{ $customer->router?->name ?? 'Default' }} @if($customer->sync_error)<span class="text-danger small">({{ $customer->sync_error }})</span>@endif</td></tr>
        </tbody></table></div></div>

    <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header">Connection action</div><div class="card-body">
        <form method="post" action="{{ route('support.connection', $customer) }}" class="row g-2">@csrf
            <div class="col-md-5"><select name="activity_name" class="form-select form-select-sm" required>
                <option value="">Select action</option>
                <option value="enable">Enable</option><option value="disable">Disable</option>
                <option value="deactivate">Deactivate</option><option value="reactivate">Reactivate</option>
                <option value="kick">Drop active session</option>
            </select></div>
            <div class="col-md-7"><input name="details" class="form-control form-control-sm" placeholder="Reason / details" required></div>
            <div class="col-12"><button class="btn btn-warning btn-sm">Apply</button></div>
        </form></div></div></div>

    <div class="col-12"><div class="card shadow-sm"><div class="card-header">Recent activity</div>
        <table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Activity</th><th>Remarks</th><th>By</th></tr></thead><tbody>
            @forelse($customer->activities->take(10) as $a)
                <tr><td>{{ $a->created_at->format('d M Y H:i') }}</td><td>{{ $a->activity }}</td><td>{{ $a->remarks }}</td><td>{{ $a->user?->name ?? 'system' }}</td></tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">No activity.</td></tr>
            @endforelse
        </tbody></table></div></div>
</div>
@endif
@endsection
