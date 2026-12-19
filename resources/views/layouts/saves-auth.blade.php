<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#f6f8fc">
    <title>@yield('title', 'Entrar · NPShop Saves')</title>
    <link rel="icon" href="{{ asset('assets/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/style.min.css') }}">
    <style>
        body { min-height: 100vh; background: #f6f8fc; }
        body[data-theme="dark"] { background: #121820; color: #e0e6ef; }
        .saves-auth-card { width: min(100% - 2rem, 440px); margin: 8vh auto; }
    </style>
    @stack('styles')
</head>
<body>
    <main class="saves-auth-card">
        <a class="d-inline-flex align-items-center gap-2 mb-4 text-decoration-none" href="{{ route('home') }}">
            <img src="{{ asset('assets/logo.png') }}" alt="" width="38" height="38">
            <span class="fw-bold fs-4">NPShop Saves</span>
        </a>
        @yield('content')
    </main>
    <script src="{{ asset('dist/libs/jquery/dist/jquery.min.js') }}"></script>
    <script src="{{ asset('dist/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    @stack('script-page')
</body>
</html>
