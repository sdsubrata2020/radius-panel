@extends('layouts.front')
@section('title', 'Connection request')
@section('content')
<form method="post" action="{{ route('front.connection.store') }}" class="card shadow-sm">@csrf
<div class="card-body row g-2">
    @include('partials.input', ['name' => 'name', 'label' => 'Your name', 'required' => true])
    @include('partials.input', ['name' => 'contact', 'label' => 'Mobile', 'required' => true])
    <div class="col-12"><label class="form-label small">Address</label><textarea name="address" class="form-control form-control-sm" rows="2"></textarea></div>
    @include('partials.input', ['name' => 'package_interest', 'label' => 'Interested package'])
    <div class="col-12"><button class="btn btn-primary">Submit request</button></div>
</div></form>
@endsection