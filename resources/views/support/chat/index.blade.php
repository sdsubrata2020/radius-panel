@extends('layouts.app')
@section('title', 'Live chat')
@section('content')
<div class="list-group">@foreach($threads as $thread)<a href="{{ route('chat.show', $thread) }}" class="list-group-item list-group-item-action">{{ $thread->subject ?? 'Thread #'.$thread->id }} — {{ $thread->customer?->username ?? 'Guest' }}</a>@endforeach</div>
@endsection