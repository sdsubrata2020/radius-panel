<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>@yield('title', 'My connection') | {{ config('app.name') }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/panel.css') }}?v={{ @filemtime(public_path('css/panel.css')) }}" rel="stylesheet">
</head>
<body>
@php $u = auth()->user(); $setting = \App\Models\Setting::query()->first(); $company = $setting?->company_name ?: config('app.name'); @endphp
<header class="topbar" style="margin:0; position:sticky">
    <a href="{{ route('portal.home') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark fw-semibold">
        <span class="avatar"><i class="bi bi-wifi"></i></span>
        <span>{{ $company }} <small class="text-muted fw-normal d-none d-sm-inline">Customer Portal</small></span>
    </a>
    <div class="ms-auto d-flex align-items-center gap-2">
        <a href="{{ route('portal.password') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-key"></i> Password</a>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-right"></i> Logout</button></form>
    </div>
</header>
<main class="page" style="max-width:900px;margin:0 auto">
    <h1 class="page-title">@yield('heading', trim($__env->yieldContent('title')))</h1>
    @foreach(['success' => 'success', 'error' => 'danger', 'warning' => 'warning'] as $key => $cls)
        @if(session($key))<div class="alert alert-{{ $cls }} alert-dismissible fade show">{{ session($key) }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @endforeach
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
</main>
<footer class="page-footer text-center">&copy; {{ date('Y') }} {{ $company }} · {{ $u->name }}</footer>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
