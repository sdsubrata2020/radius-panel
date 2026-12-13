@extends('layouts.app')
@section('title', 'Payroll')
@section('content')
<form method="post" action="{{ route('payroll.store') }}" class="mb-3 d-flex gap-2">@csrf<input name="period" class="form-control form-control-sm" style="max-width:10rem" placeholder="2026-01" required><button class="btn btn-primary btn-sm">New run</button></form>
<ul class="list-group">@foreach($runs as $run)<li class="list-group-item"><a href="{{ route('payroll.show', $run) }}">{{ $run->period }}</a> ({{ $run->items_count }} lines)</li>@endforeach</ul>
@endsection