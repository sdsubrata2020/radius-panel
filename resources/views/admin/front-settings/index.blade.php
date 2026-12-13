@extends('layouts.app')
@section('title', 'Front website')
@section('content')
<form method="post" action="{{ route('front-settings.pages.store') }}" class="card shadow-sm mb-3">@csrf<div class="card-body row g-2">
<input name="slug" class="form-control form-control-sm" placeholder="slug" required>
<input name="title" class="form-control form-control-sm" placeholder="Title" required>
<textarea name="body" class="form-control form-control-sm" rows="2" placeholder="Body"></textarea>
<button class="btn btn-primary btn-sm">Add page</button></div></form>
<h2 class="h6">Connection requests</h2>
<table class="table table-sm table-striped mb-4"><thead><tr><th>Name</th><th>Contact</th><th>Status</th><th>Convert</th></tr></thead>
<tbody>@foreach($requests as $req)<tr><td>{{ $req->name }}</td><td>{{ $req->contact }}</td><td>{{ $req->status }}</td>
<td>@if($req->status === 'pending')<form method="post" action="{{ route('connection-requests.convert', $req) }}" class="row g-1">@csrf
<input name="username" class="form-control form-control-sm" placeholder="username" required>
<input name="pppoe_password" class="form-control form-control-sm" placeholder="password" required>
<input name="pop_id" class="form-control form-control-sm" placeholder="pop_id" required>
<input name="package_id" class="form-control form-control-sm" placeholder="package_id" required>
<button class="btn btn-sm btn-success">Create customer</button></form>@endif</td></tr>@endforeach</tbody></table>
<h2 class="h6">Pages</h2><ul>@foreach($pages as $p)<li>{{ $p->title }} ({{ $p->slug }})</li>@endforeach</ul>
@endsection