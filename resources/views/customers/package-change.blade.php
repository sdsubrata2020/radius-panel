@extends('layouts.app')
@section('title', 'Package Change')

@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="get" action="{{ route('package-change') }}" class="row g-2">
        <div class="col-md-2"><label class="form-label small">Search By</label>
            <select name="type" class="form-select form-select-sm">@foreach(['username' => 'Username', 'cid' => 'CID', 'name' => 'Name', 'contact' => 'Contact'] as $k => $v)<option value="{{ $k }}" @selected(request('type') == $k)>{{ $v }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Value</label><input name="value" value="{{ request('value') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2"><label class="form-label small">POP Name <span class="text-danger">*</span></label>
            <select name="pop" class="form-select form-select-sm" required><option value="">Select POP</option>@foreach($pops as $p)<option value="{{ $p->id }}" @selected(($filters['pop'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Area</label>
            <select name="area" class="form-select form-select-sm"><option value="">All</option>@foreach($areas as $a)<option value="{{ $a->id }}" @selected(($filters['area'] ?? '') == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Billing Cycle</label>
            <select name="billing_cycle" class="form-select form-select-sm"><option value="">All</option>@foreach($cycles as $c)<option value="{{ $c->id }}" @selected(($filters['billing_cycle'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">User Status</label>
            <select name="state" class="form-select form-select-sm"><option value="">All</option>@foreach(['active', 'expired', 'disabled', 'deactive'] as $s)<option value="{{ $s }}" @selected(($filters['state'] ?? '') == $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label small">Current Package</label>
            <select name="package" class="form-select form-select-sm"><option value="">All</option>@foreach($packages as $p)<option value="{{ $p->id }}" @selected(($filters['package'] ?? '') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-12"><button class="btn btn-primary btn-sm">Search</button> <a href="{{ route('package-change') }}" class="btn btn-outline-secondary btn-sm">Reset</a></div>
    </form>
</div></div>

@if($searched)
<form method="post" action="{{ route('package-change.apply') }}">
    @csrf
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <span>{{ $customers->count() }} customer(s)</span>
            <select name="package_id" class="form-select form-select-sm w-auto" required><option value="">New package...</option>@foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->name }} - {{ number_format((float) $p->price, 2) }}</option>@endforeach</select>
            <div class="form-check"><input type="hidden" name="update_price" value="0"><input class="form-check-input" type="checkbox" name="update_price" value="1" id="up" checked><label class="form-check-label small" for="up">Update bill amount</label></div>
            <button class="btn btn-sm btn-warning" onclick="return confirm('Change package for the selected customers?')">Change selected</button>
        </div>
        <div class="table-responsive"><table class="table table-sm table-striped mb-0 stack-mobile nowrap">
            <thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.rc').forEach(c => c.checked = this.checked)"></th><th>CID</th><th>Username</th><th>Name</th><th>Status</th><th>Package</th><th>Bill</th><th>POP</th></tr></thead>
            <tbody>
            @forelse($customers as $c)
                <tr><td><input type="checkbox" class="rc" name="ids[]" value="{{ $c->id }}"></td><td>{{ $c->cid }}</td><td><a href="{{ route('customers.show', $c) }}">{{ $c->username }}</a></td><td>{{ $c->name }}</td><td>{{ ucfirst($c->status) }}</td><td>{{ $c->package?->name }}</td><td>{{ number_format((float) $c->bill_amount, 2) }}</td><td>{{ $c->pop?->name }}</td></tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted">No matching customers.</td></tr>
            @endforelse
            </tbody></table></div>
    </div>
</form>
@endif
@endsection
