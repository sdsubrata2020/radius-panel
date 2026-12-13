@extends('layouts.app')
@section('title', 'Create invoice')
@section('content')
<form method="post" action="{{ route('invoices.store') }}" class="card shadow-sm">@csrf<div class="card-body row g-2">
<div class="col-md-6"><label class="form-label small">Customer</label><select name="customer_id" class="form-select form-select-sm" required><option value="">Select</option>@foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->username }} — {{ $c->name }}</option>@endforeach</select></div>
@include('partials.input', ['name' => 'amount', 'label' => 'Amount', 'type' => 'number', 'step' => '0.01', 'required' => true, 'model' => $invoice])
@include('partials.input', ['name' => 'discount', 'label' => 'Discount', 'type' => 'number', 'step' => '0.01', 'model' => $invoice])
@include('partials.input', ['name' => 'late_fee', 'label' => 'Late fee', 'type' => 'number', 'step' => '0.01', 'model' => $invoice])
@include('partials.input', ['name' => 'due_date', 'label' => 'Due date', 'type' => 'date', 'required' => true, 'model' => $invoice])
<div class="col-12"><label class="form-label small">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
<div class="col-12"><button class="btn btn-primary">Save</button></div></div></form>
@endsection