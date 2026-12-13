@extends('layouts.app')
@section('title', 'New ticket')
@section('content')
<form method="post" action="{{ route('tickets.store') }}" class="card shadow-sm">@csrf<div class="card-body row g-2">
@include('partials.input', ['name' => 'customer_id', 'label' => 'Customer ID (optional)', 'model' => $ticket])
@include('partials.input', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'model' => $ticket])
<div class="col-12"><label class="form-label small">Description</label><textarea name="body" class="form-control form-control-sm" rows="4" required></textarea></div>
<div class="col-12"><button class="btn btn-primary">Open ticket</button></div></div></form>
@endsection