@extends('layouts.app')
@section('title', 'Payment gateways')
@section('content')
<form method="post" action="{{ route('gateways.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<div class="col-md-3"><input name="name" class="form-control form-control-sm" placeholder="Name" required></div>
<div class="col-md-2"><select name="driver" class="form-select form-select-sm">@foreach(['bkash','nagad','ssl','rocket','other'] as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach</select></div>
<div class="col-md-5"><input name="credentials" class="form-control form-control-sm" placeholder='Credentials JSON {"key":"..."}'></div>
<div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Add</button></div></div></form>
<div class="card shadow-sm"><table class="table table-sm mb-0"><thead><tr><th>Name</th><th>Driver</th><th>Active</th><th></th></tr></thead>
<tbody>@foreach($gateways as $g)<tr><td>{{ $g->name }}</td><td>{{ $g->driver }}</td><td>{{ $g->is_active ? 'Yes' : 'No' }}</td>
<td><form method="post" action="{{ route('gateways.destroy', $g) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>@endforeach</tbody></table></div>
@endsection