@extends('layouts.app')
@section('title', 'Conflicts')
@section('content')
<form method="get" class="mb-3"><select name="router_id" class="form-select form-select-sm" style="max-width:20rem" onchange="this.form.submit()">@foreach($routers as $r)<option value="{{ $r->id }}" @selected($router?->id == $r->id)>{{ $r->name }}</option>@endforeach</select></form>
@if($error)<div class="alert alert-warning">{{ $error }}</div>@endif
<div class="row g-3">
<div class="col-md-4"><div class="card shadow-sm"><div class="card-header">Panel only ({{ $onlyPanel->count() }})</div><ul class="list-group list-group-flush small">@foreach($onlyPanel as $u)<li class="list-group-item">{{ $u }}</li>@endforeach</ul></div></div>
<div class="col-md-4"><div class="card shadow-sm"><div class="card-header">Router only ({{ $onlyRouter->count() }})</div><ul class="list-group list-group-flush small">@foreach($onlyRouter as $u)<li class="list-group-item">{{ $u }}</li>@endforeach</ul></div></div>
<div class="col-md-4"><div class="card shadow-sm"><div class="card-header">Matched ({{ $both->count() }})</div><ul class="list-group list-group-flush small">@foreach($both->take(20) as $u)<li class="list-group-item">{{ $u }}</li>@endforeach</ul></div></div>
</div>
@endsection