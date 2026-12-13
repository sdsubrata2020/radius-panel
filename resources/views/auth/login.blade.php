<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title>Sign in | {{ config('app.name') }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/panel.css') }}?v={{ @filemtime(public_path('css/panel.css')) }}" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="card auth-card border-0">
        <div class="card-body p-4 p-sm-5">
            <div class="auth-logo"><i class="bi bi-wifi"></i></div>
            <h1 class="h4 text-center mb-1">{{ config('app.name') }}</h1>
            <p class="text-center text-muted mb-4">Admin, reseller or customer login</p>
            @if($errors->any())<div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>@endif
            <form method="post" action="{{ route('login.attempt') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="login">Email or username</label>
                    <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control form-control-lg fs-6" autocomplete="username" required autofocus placeholder="admin@… or PPPoE username">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control form-control-lg fs-6" autocomplete="current-password" required>
                </div>
                <div class="form-check mb-4">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
                <button class="btn btn-primary btn-lg fs-6 w-100">Sign in</button>
            </form>
            <p class="text-muted small text-center mt-3 mb-0">Customers: use your PPPoE username after the admin enables portal access.</p>
        </div>
    </div>
</div>
</body>
</html>
