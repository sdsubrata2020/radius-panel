@extends('layouts.app')
@section('title', 'Network map')
@section('content')
<div class="card shadow-sm"><div class="card-body"><p class="small text-muted">Router markers from latitude / longitude (Device Manager).</p>
<ul class="list-group list-group-flush">@forelse($routers as $r)<li class="list-group-item">{{ $r->name }} — {{ $r->latitude }}, {{ $r->longitude }} @if($r->host)<span class="text-muted">({{ $r->host }})</span>@endif</li>@empty<li class="list-group-item text-muted">No geotagged routers. Set lat/lng on Device Manager.</li>@endforelse</ul></div></div>
@endsection