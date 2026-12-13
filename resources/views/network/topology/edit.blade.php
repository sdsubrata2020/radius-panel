@extends('layouts.app')
@section('title', 'Edit topology')
@section('content')
<form method="post" action="{{ route('topology.update', $topology) }}">@csrf @method('PUT')<div class="card shadow-sm"><div class="card-body">
<input name="name" value="{{ $topology->name }}" class="form-control form-control-sm mb-2" required>
<textarea name="nodes" class="form-control form-control-sm mb-2" rows="6">{{ json_encode($topology->nodes, JSON_PRETTY_PRINT) }}</textarea>
<textarea name="edges" class="form-control form-control-sm mb-2" rows="4">{{ json_encode($topology->edges, JSON_PRETTY_PRINT) }}</textarea>
<button class="btn btn-primary">Update</button></div></div></form>
@endsection