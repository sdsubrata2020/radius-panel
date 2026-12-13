@extends('layouts.app')
@section('title', 'Payroll '.$run->period)
@section('content')
<form method="post" action="{{ route('payroll.items.store', $run) }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<select name="employee_id" class="form-select form-select-sm col-md-4">@foreach(\App\Models\Employee::orderBy('name')->get() as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach</select>
@include('partials.input', ['name' => 'basic_salary', 'type' => 'number', 'step' => '0.01', 'label' => 'Basic', 'required' => true])
<button class="btn btn-primary btn-sm">Add line</button></div></form>
<table class="table table-sm"><thead><tr><th>Employee</th><th>Basic</th><th>Net</th></tr></thead>
<tbody>@foreach($run->items as $i)<tr><td>{{ $i->employee->name }}</td><td>{{ $i->basic_salary }}</td><td>{{ $i->net_pay }}</td></tr>@endforeach</tbody></table>
@endsection