@extends('layouts.app')
@section('title', 'Inventory purchases')
@section('content')
<form method="post" action="{{ route('inventory.purchases.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<select name="inventory_item_id" class="form-select form-select-sm" required>@foreach($items as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select>
<input name="qty" type="number" step="0.01" class="form-control form-control-sm" placeholder="Qty" required>
<input name="unit_cost" type="number" step="0.01" class="form-control form-control-sm" placeholder="Unit cost" required>
<input name="purchased_at" type="date" class="form-control form-control-sm" value="{{ now()->toDateString() }}" required>
<button class="btn btn-primary btn-sm">Record</button></div></form>
<table class="table table-sm">@foreach($purchases as $p)<tr><td>{{ $p->item->name }}</td><td>{{ $p->qty }}</td><td>{{ $p->purchased_at->format('Y-m-d') }}</td></tr>@endforeach</table>
@endsection