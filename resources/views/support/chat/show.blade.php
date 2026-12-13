@extends('layouts.app')
@section('title', 'Chat #'.$thread->id)
@section('content')
@foreach($thread->messages as $m)<div class="mb-2 p-2 border rounded small"><strong>{{ $m->sender_type }}</strong>: {{ $m->body }}</div>@endforeach
<form method="post" action="{{ route('chat.message', $thread) }}">@csrf<textarea name="body" class="form-control form-control-sm" required></textarea><button class="btn btn-primary btn-sm mt-2">Send</button></form>
@endsection