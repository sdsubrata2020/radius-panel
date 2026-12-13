<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ route('front.home') }}">{{ config('app.name') }}</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="{{ route('front.connection') }}">Get connection</a>
            <a class="nav-link" href="{{ route('login') }}">Staff login</a>
        </div>
    </div>
</nav>
<main class="container pb-5">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @yield('content')
</main>
</body>
</html>