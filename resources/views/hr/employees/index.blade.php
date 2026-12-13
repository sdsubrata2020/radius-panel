@extends('layouts.app')
@section('title', 'Employees')
@section('content')
<form method="post" action="{{ route('employees.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
@include('partials.input', ['name' => 'name', 'label' => 'Name', 'required' => true])
@include('partials.input', ['name' => 'designation', 'label' => 'Designation'])
<button class="btn btn-primary btn-sm">Add</button></div></form>
<table class="table table-sm table-striped"><thead><tr><th>Name</th><th>Role</th><th>Active</th></tr></thead>
<tbody>@foreach($employees as $e)<tr><td>{{ $e->name }}</td><td>{{ $e->designation }}</td><td>{{ $e->is_active ? 'Yes' : 'No' }}</td></tr>@endforeach</tbody></table>
@endsection