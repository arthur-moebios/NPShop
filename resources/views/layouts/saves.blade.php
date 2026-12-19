<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="description" content="Gerencie e proteja seus saves com o NPShop.">
    <meta name="theme-color" content="#f6f8fc">
    <title>@yield('title', 'NPShop Saves')</title>
    <link rel="icon" href="{{ asset('assets/logo.png') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/style.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/system-refine.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    @stack('styles')
    @stack('head')
    <style>
        :root { color-scheme: light dark; }
        body { min-height: 100vh; background: #edf1f6; }
        body[data-theme="dark"] { background: #121820; color: #e0e6ef; }
        .nps-saves-main { width: min(100% - 1.5rem, 1320px); margin: 1.15rem auto 3rem; }
        .nps-saves-footer { padding: 1rem; color: #64748b; text-align: center; font-size: .8rem; }
        .saves-brand-logo { display:block; width:26px; height:26px; padding:2px; border-radius:6px; background:#fff; object-fit:contain; }
        .saves-brand-subtitle { font-weight:400; opacity:.8; }
        .saves-nav { border-bottom:1px solid #e4e9f0; background:#fff; }
        .saves-nav-inner { width:min(100% - 1.5rem,1500px); margin:auto; display:flex; gap:.25rem; padding:.4rem 0; }
        .saves-nav a { display:inline-flex; align-items:center; gap:.42rem; color:#475467; text-decoration:none; font-size:.86rem; padding:.48rem .78rem; border-radius:7px; }
        .saves-nav a svg { width:15px; height:15px; stroke-width:1.8; }
        .saves-nav a:hover { background:#f2f5fa; color:#172033; }
        .saves-nav a.active { color:#1746a2; background:#edf3ff; font-weight:600; }
        .mobile-bottom-nav { display:none; }
        .saves-account-link { white-space:nowrap; }
        body[data-theme="dark"] .saves-nav { background:#19212c; border-color:#303b4b; }
        body[data-theme="dark"] .saves-nav a { color:#c7d0dc; }
        body[data-theme="dark"] .saves-nav a.active { background:#263952; color:#cfe0ff; }
        @media (max-width:767px) {
            .saves-nav { display:none; }
            .mobile-bottom-nav { position:fixed; z-index:1030; left:0; right:0; bottom:0; display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.1rem; padding:.45rem .35rem calc(.45rem + env(safe-area-inset-bottom)); background:#fff; border-top:1px solid #e4e9f0; box-shadow:0 -4px 16px rgba(16,24,40,.07); }
            .mobile-bottom-nav .nav-item { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:.14rem; min-height:44px; color:#667085; text-decoration:none; font-size:.68rem; }
            .mobile-bottom-nav .nav-item svg { width:17px; height:17px; stroke-width:1.8; }
            .mobile-bottom-nav .nav-item.active { color:#1746a2; font-weight:700; }
            .nps-saves-main { margin-bottom:5.5rem; }
            body[data-theme="dark"] .mobile-bottom-nav { background:#19212c; border-color:#303b4b; }
            body[data-theme="dark"] .mobile-bottom-nav .nav-item { color:#aab5c5; }
            body[data-theme="dark"] .mobile-bottom-nav .nav-item.active { color:#cfe0ff; }
        }
    </style>
</head>
<body>
    @include('partials.saves.menu')

    <main id="main-wrapper" class="nps-saves-main">
        @yield('content')
    </main>

    @include('partials.saves.bottom_nav')
    <footer class="nps-saves-footer">NPShop Saves</footer>

    <script src="{{ asset('dist/libs/jquery/dist/jquery.min.js') }}"></script>
    <script src="{{ asset('dist/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('dist/js/feather.min.js') }}"></script>
    <script src="{{ asset('dist/js/plugins/sweetalert2.all.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script>
        window.NPS = window.NPS || {};
        if (window.feather && typeof window.feather.replace === 'function') {
            window.feather.replace();
        }
        if (window.toastr) {
            toastr.options = { closeButton: true, newestOnTop: true, progressBar: true,
                positionClass: 'toast-top-right', timeOut: 5000 };
        }
    </script>
    @stack('script-page')
</body>
</html>
