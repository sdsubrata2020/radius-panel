@extends('layouts.app')
@section('title', 'Topology')
@section('content')
<form method="post" action="{{ route('topology.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body">
<input name="name" class="form-control form-control-sm mb-2" placeholder="Layout name" required>
<label class="small">Nodes JSON</label><textarea name="nodes" class="form-control form-control-sm mb-2" rows="3">[{"id":"core","label":"Core"}]</textarea>
<label class="small">Edges JSON</label><textarea name="edges" class="form-control form-control-sm mb-2" rows="2">[]</textarea>
<button class="btn btn-primary btn-sm">Save layout</button></div></form>
<ul class="list-group">@foreach($layouts as $layout)<li class="list-group-item"><a href="{{ route('topology.edit', $layout) }}">{{ $layout->name }}</a></li>@endforeach</ul>
@endsection