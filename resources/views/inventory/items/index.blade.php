@extends('layouts.app')
@section('title', 'Inventory stock')
@section('content')
<form method="post" action="{{ route('inventory.items.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<input name="name" class="form-control form-control-sm" placeholder="Item name" required>
<input name="sku" class="form-control form-control-sm" placeholder="SKU">
<button class="btn btn-primary btn-sm">Add item</button></div></form>
<table class="table table-sm table-striped"><thead><tr><th>Name</th><th>SKU</th><th>Stock</th><th></th></tr></thead>
<tbody>@foreach($items as $item)<tr><td>{{ $item->name }}</td><td>{{ $item->sku }}</td><td>{{ $item->stock_qty }}</td><td><a href="{{ route('inventory.items.show', $item) }}">View</a></td></tr>@endforeach</tbody></table>
@endsection