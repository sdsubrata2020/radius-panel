@extends('layouts.app')
@section('title', 'Attendance')
@section('content')
<form method="post" action="{{ route('attendance.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<div class="col-md-4"><select name="employee_id" class="form-select form-select-sm" required>@foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select></div>
@include('partials.input', ['name' => 'date', 'label' => 'Date', 'type' => 'date', 'required' => true])
@include('partials.input', ['name' => 'check_in', 'label' => 'Check in', 'type' => 'time'])
<button class="btn btn-primary btn-sm">Save</button></div></form>
<table class="table table-sm"><thead><tr><th>Employee</th><th>Date</th><th>In</th><th>Out</th></tr></thead>
<tbody>@foreach($rows as $r)<tr><td>{{ $r->employee->name }}</td><td>{{ $r->date->format('Y-m-d') }}</td><td>{{ $r->check_in }}</td><td>{{ $r->check_out }}</td></tr>@endforeach</tbody></table>
@endsection