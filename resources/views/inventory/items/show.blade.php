@extends('layouts.app')
@section('title', $item->name)
@section('content')
<p>Stock: <strong>{{ $item->stock_qty }}</strong> {{ $item->unit }}</p>
<form method="post" action="{{ route('inventory.items.move', $item) }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<select name="type" class="form-select form-select-sm col-md-2"><option value="in">In</option><option value="out">Out</option></select>
<input name="qty" type="number" step="0.01" class="form-control form-control-sm col-md-2" required>
<button class="btn btn-primary btn-sm">Move stock</button></div></form>
<table class="table table-sm small"><thead><tr><th>Type</th><th>Qty</th><th>Note</th></tr></thead>
<tbody>@foreach($item->movements as $m)<tr><td>{{ $m->type }}</td><td>{{ $m->qty }}</td><td>{{ $m->note }}</td></tr>@endforeach</tbody></table>
@endsection