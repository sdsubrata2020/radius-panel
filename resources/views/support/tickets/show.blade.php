@extends('layouts.app')
@section('title', 'Ticket #'.$ticket->id)
@section('content')
<div class="card shadow-sm mb-3"><div class="card-body"><h2 class="h5">{{ $ticket->subject }}</h2><p>{{ $ticket->body }}</p></div></div>
@foreach($ticket->replies as $r)<div class="card mb-2"><div class="card-body small"><strong>{{ $r->user?->name }}</strong><p class="mb-0">{{ $r->body }}</p></div></div>@endforeach
<form method="post" action="{{ route('tickets.reply', $ticket) }}" class="card shadow-sm">@csrf<div class="card-body"><textarea name="body" class="form-control form-control-sm" rows="3" required></textarea><button class="btn btn-primary btn-sm mt-2">Reply</button></div></form>
@endsection