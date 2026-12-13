@extends('layouts.app')
@section('title', 'Import preview')
@section('content')
<div class="card shadow-sm mb-3"><div class="card-body">
<p>Rows: <strong>{{ $batch->summary['total'] ?? 0 }}</strong> @if(!empty($batch->summary['errors']))<span class="text-danger">{{ count($batch->summary['errors']) }} warnings</span>@endif</p>
<form method="post" action="{{ route('bulk-import.commit', $batch) }}">@csrf<button class="btn btn-success" onclick="return confirm('Commit import?')">Commit import</button></form>
</div></div>
<pre class="small bg-light p-2 border rounded">{{ json_encode($batch->summary['preview'] ?? [], JSON_PRETTY_PRINT) }}</pre>
@endsection