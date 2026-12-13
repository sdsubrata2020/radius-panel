@extends('layouts.app')
@section('title', 'Telegram')
@section('content')
<form method="post" action="{{ route('telegram.links.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<div class="col-md-3"><input name="customer_id" class="form-control form-control-sm" placeholder="Customer ID" required></div>
<div class="col-md-3"><input name="chat_id" class="form-control form-control-sm" placeholder="Chat ID" required></div>
<div class="col-md-3"><input name="username" class="form-control form-control-sm" placeholder="@telegram"></div>
<div class="col-md-3"><button class="btn btn-primary btn-sm w-100">Link</button></div></div></form>
<div class="row g-3"><div class="col-md-6"><div class="card shadow-sm"><div class="card-header">Links</div><table class="table table-sm mb-0">@foreach($links as $l)<tr><td>{{ $l->customer?->username }}</td><td>{{ $l->chat_id }}</td></tr>@endforeach</table></div></div>
<div class="col-md-6"><div class="card shadow-sm"><div class="card-header">Inbox</div>@foreach($messages as $m)<div class="border-bottom p-2 small"><strong>{{ $m->direction }}</strong> {{ Str::limit($m->body, 80) }}</div>@endforeach</div></div></div>
@endsection