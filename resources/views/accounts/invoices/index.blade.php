@extends('layouts.app')
@section('title', 'Invoice Centre')
@section('content')
<div class="mb-3"><a href="{{ route('invoices.create') }}" class="btn btn-sm btn-primary">Create invoice</a></div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0">
<thead><tr><th>No</th><th>Customer</th><th>Amount</th><th>Due</th><th>Status</th><th></th></tr></thead>
<tbody>@forelse($invoices as $inv)
<tr><td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->invoice_no }}</a></td><td>{{ $inv->customer?->username }}</td><td>{{ number_format($inv->totalDue(), 2) }}</td><td>{{ $inv->due_date->format('d M Y') }}</td><td><span class="badge bg-secondary">{{ $inv->status }}</span></td>
<td>@if($inv->status === 'open' && auth()->user()->isAdmin())<form method="post" action="{{ route('invoices.void', $inv) }}">@csrf<button class="btn btn-sm btn-outline-danger">Void</button></form>@endif</td></tr>
@empty<tr><td colspan="6" class="text-center text-muted">No invoices.</td></tr>@endforelse</tbody></table></div>
@if($invoices->hasPages())<div class="card-footer">{{ $invoices->links() }}</div>@endif</div>
@endsection