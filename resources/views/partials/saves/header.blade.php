<header class="topbar navbar navbar-expand-md px-3">
    <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('save.index') }}">
        <img class="saves-brand-logo" src="{{ asset('assets/logo.png') }}" alt="NPShop" width="26" height="26">
        <span>NPShop <span class="saves-brand-subtitle">Saves</span></span>
    </a>
    @auth
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="text-white">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">Sair</button>
            </form>
        </div>
    @endauth
</header>
