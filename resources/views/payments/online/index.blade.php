@extends('layouts.app')
@section('title', 'Online payments')
@section('content')
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>ID</th><th>Amount</th><th>Trx</th><th>Phone</th><th>Status</th><th>Assign</th></tr></thead>
<tbody>@forelse($payments as $p)
<tr><td>{{ $p->id }}</td><td>{{ number_format((float)$p->amount,2) }}</td><td>{{ $p->trx_id }}</td><td>{{ $p->payer_phone }}</td><td>{{ $p->status }}</td>
<td>@if($p->status === 'needs_review')
<form method="post" action="{{ route('online-payments.assign', $p) }}" class="d-flex gap-1">@csrf<input name="customer_id" class="form-control form-control-sm" placeholder="Customer ID" required style="max-width:6rem">
<button class="btn btn-sm btn-success">Apply</button></form>
<form method="post" action="{{ route('online-payments.dismiss', $p) }}" class="mt-1">@csrf<button class="btn btn-sm btn-outline-secondary">Dismiss</button></form>
@else {{ $p->customer?->username ?? '—' }} @endif</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted">Inbox empty.</td></tr>@endforelse</tbody></table></div></div>
@endsection