@extends('layouts.app')
@section('title', 'Bill Collection')

@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
    <form method="get" class="row g-2">
        <div class="col-md-6"><input name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Username, name, CID or contact" required></div>
        <div class="col-auto"><button class="btn btn-primary btn-sm">Search</button></div>
    </form>
</div></div>

@if($q !== '' && $customers->isEmpty())
    <div class="alert alert-warning">No customer found.</div>
@endif

@foreach($customers as $c)
<div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between">
        <span><a href="{{ route('customers.show', $c) }}">{{ $c->username }}</a> - {{ $c->name }} ({{ $c->cid }})</span>
        <span><span class="badge text-bg-{{ $c->status_badge }}">{{ ucfirst($c->status) }}</span></span>
    </div>
    <div class="card-body">
        <div class="row small mb-2">
            <div class="col-md-3">Package: <strong>{{ $c->package?->name }}</strong></div>
            <div class="col-md-3">Bill: <strong>{{ number_format((float) $c->bill_amount, 2) }}</strong></div>
            <div class="col-md-3">Due: <strong class="{{ $c->due_amount > 0 ? 'text-danger' : '' }}">{{ number_format((float) $c->due_amount, 2) }}</strong></div>
            <div class="col-md-3">Expires: <strong>{{ $c->expire_date?->format('d M Y') ?? '-' }}</strong></div>
        </div>
        <form method="post" action="{{ route('bills.collect', $c) }}" class="row g-2">@csrf
            <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" value="{{ $c->due_amount > 0 ? $c->due_amount : $c->bill_amount }}" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><select name="type" class="form-select form-select-sm">@foreach(['cash', 'bkash', 'nagad', 'bank', 'adjustment'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
            <div class="col-md-2"><input name="trx_id" class="form-control form-control-sm" placeholder="TrxID (bkash/nagad)"></div>
            <div class="col-md-3"><input name="remarks" class="form-control form-control-sm" placeholder="Remarks"></div>
            <div class="col-md-1 d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" name="otc" value="1" id="otc{{ $c->id }}"><label class="form-check-label small" for="otc{{ $c->id }}">OTC</label></div></div>
            <div class="col-md-2"><button class="btn btn-success btn-sm w-100">Collect</button></div>
        </form>
    </div>
</div>
@endforeach
@endsection
