@extends('layouts.app')
@section('title', 'SMS center')
@section('content')
<form method="post" action="{{ route('sms.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<div class="col-md-3"><input name="name" class="form-control form-control-sm" placeholder="Template name" required></div>
<div class="col-md-7"><input name="body" class="form-control form-control-sm" placeholder="Message body" required></div>
<div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Add</button></div></div></form>
<div class="row g-3"><div class="col-md-6"><div class="card shadow-sm"><div class="card-header">Templates</div><ul class="list-group list-group-flush">@foreach($templates as $t)<li class="list-group-item d-flex justify-content-between"><span>{{ $t->name }}</span><form method="post" action="{{ route('sms.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger">×</button></form></li>@endforeach</ul></div>
<div class="col-md-6"><div class="card shadow-sm"><div class="card-header">Recent logs</div><ul class="list-group list-group-flush small">@foreach($logs as $l)<li class="list-group-item">{{ $l->to }} — {{ $l->status }}</li>@endforeach</ul></div></div></div>
@endsection