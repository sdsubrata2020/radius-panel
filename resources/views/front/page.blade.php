@extends('layouts.front')
@section('title', $page->title)
@section('content')
<article class="bg-white p-4 rounded shadow-sm">{!! nl2br(e($page->body)) !!}</article>
@endsection