@extends('layouts.app')
@section('title', 'Bulk import')
@section('content')
@if(auth()->user()->isAdmin())
<form method="post" action="{{ route('bulk-import.upload') }}" enctype="multipart/form-data" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<div class="col-md-6"><label class="form-label small">CSV file</label><input type="file" name="file" class="form-control form-control-sm" required accept=".csv,text/csv"></div>
<div class="col-12"><button class="btn btn-primary btn-sm">Upload &amp; preview</button></div></div></form>
@endif
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>ID</th><th>File</th><th>Status</th><th>By</th><th>Date</th></tr></thead>
<tbody>@forelse($batches as $b)<tr><td>{{ $b->id }}</td><td>{{ $b->filename }}</td><td>{{ $b->status }}</td><td>{{ $b->user?->name }}</td><td>{{ $b->created_at->format('d M Y') }}</td></tr>@empty<tr><td colspan="5" class="text-muted text-center">No imports yet.</td></tr>@endforelse</tbody></table></div></div>
@endsection