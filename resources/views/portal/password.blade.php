@extends('layouts.portal')
@section('title', 'Change password')

@section('content')
<div class="card shadow-sm" style="max-width:480px">
    <div class="card-body">
        <form method="post" action="{{ route('portal.password.update') }}">@csrf
            <div class="mb-3"><label class="form-label">Current password</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" name="password_confirmation" class="form-control" required></div>
            <button class="btn btn-primary">Update password</button>
            <a href="{{ route('portal.home') }}" class="btn btn-outline-secondary">Back</a>
        </form>
    </div>
</div>
@endsection
