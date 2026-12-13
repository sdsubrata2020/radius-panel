@extends('layouts.app')
@section('title', 'Leave requests')
@section('content')
<form method="post" action="{{ route('leaves.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<select name="employee_id" class="form-select form-select-sm col-md-4">@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select>
@include('partials.input', ['name' => 'from_date', 'type' => 'date', 'label' => 'From', 'required' => true])
@include('partials.input', ['name' => 'to_date', 'type' => 'date', 'label' => 'To', 'required' => true])
<button class="btn btn-primary btn-sm">Submit</button></div></form>
<table class="table table-sm table-striped">@foreach($leaves as $l)<tr><td>{{ $l->employee->name }}</td><td>{{ $l->from_date }} – {{ $l->to_date }}</td><td>{{ $l->status }}</td></tr>@endforeach</table>
@endsection