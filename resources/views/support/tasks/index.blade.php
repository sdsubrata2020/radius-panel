@extends('layouts.app')
@section('title', 'Technician tasks')
@section('content')
<form method="post" action="{{ route('tasks.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<input name="title" class="form-control form-control-sm col" placeholder="Title" required>
<button class="btn btn-primary btn-sm">Add task</button></div></form>
<table class="table table-sm table-striped"><thead><tr><th>Title</th><th>Status</th><th>Assignee</th></tr></thead>
<tbody>@foreach($tasks as $task)<tr><td>{{ $task->title }}</td><td>{{ $task->status }}</td><td>{{ $task->assignee?->name }}</td></tr>@endforeach</tbody></table>
@endsection