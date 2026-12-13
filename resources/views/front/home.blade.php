@extends('layouts.front')
@section('title', 'Home')
@section('content')
<div class="p-4 bg-white rounded shadow-sm mb-4">
    <h1 class="h3">{{ $setting->company_name ?? config('app.name') }}</h1>
    <p class="text-muted mb-0">{{ $setting->company_location ?? 'High-speed internet for your home and business.' }}</p>
</div>
@foreach($pages as $page)
<div class="card mb-3"><div class="card-body">
    <h2 class="h5"><a href="{{ route('front.page', $page->slug) }}">{{ $page->title }}</a></h2>
    <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit(strip_tags($page->body ?? ''), 160) }}</p>
</div></div>
@endforeach
<p><a class="btn btn-primary" href="{{ route('front.connection') }}">Request a new connection</a></p>
@endsection