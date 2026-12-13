@extends('layouts.app')
@section('title', 'Network events')
@section('content')
<form method="post" action="{{ route('network.events.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<input name="type" class="form-control form-control-sm" placeholder="Type" required>
<input name="message" class="form-control form-control-sm" placeholder="Message" required>
<button class="btn btn-primary btn-sm">Log</button></div></form>
<table class="table table-sm">@foreach($events as $e)<tr><td>{{ $e->type }}</td><td>{{ $e->message }}</td><td>{{ $e->resolved_at ? 'Resolved' : 'Open' }}</td></tr>@endforeach</table>
@endsection