@extends('layouts.app')
@section('title', 'CPE assets')
@section('content')
<form method="post" action="{{ route('inventory.assets.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<select name="inventory_item_id" class="form-select form-select-sm"><option value="">—</option>@foreach($items as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
<input name="serial" class="form-control form-control-sm" placeholder="Serial">
<button class="btn btn-primary btn-sm">Add asset</button></div></form>
<table class="table table-sm">@foreach($assets as $a)<tr><td>{{ $a->serial }}</td><td>{{ $a->item?->name }}</td><td>{{ $a->status }}</td></tr>@endforeach</table>
@endsection