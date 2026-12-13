@extends('layouts.app')
@section('title', 'Support tickets')
@section('content')
<a href="{{ route('tickets.create') }}" class="btn btn-sm btn-primary mb-3">New ticket</a>
<div class="card shadow-sm"><table class="table table-sm mb-0"><thead><tr><th>#</th><th>Subject</th><th>Customer</th><th>Status</th></tr></thead>
<tbody>@foreach($tickets as $t)<tr><td>{{ $t->id }}</td><td><a href="{{ route('tickets.show', $t) }}">{{ $t->subject }}</a></td><td>{{ $t->customer?->username ?? '—' }}</td><td>{{ $t->status }}</td></tr>@endforeach</tbody></table>
@if($tickets->hasPages())<div class="card-footer">{{ $tickets->links() }}</div>@endif</div>
@endsection