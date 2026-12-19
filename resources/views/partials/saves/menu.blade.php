<nav class="saves-nav" aria-label="Navegação principal">
    <div class="saves-nav-inner">
        <a class="{{ request()->routeIs('save.index', 'save.show') ? 'active' : '' }}" href="{{ route('save.index') }}"><i data-feather="archive"></i> Saves</a>
        <a class="{{ request()->routeIs('save.profile') ? 'active' : '' }}" href="{{ route('save.profile') }}"><i data-feather="activity"></i> Progresso</a>
        <a class="{{ request()->routeIs('devices.*', 'device.*') ? 'active' : '' }}" href="{{ route('devices.index') }}"><i data-feather="monitor"></i> Consoles</a>
        <a class="{{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><i data-feather="cloud"></i> Armazenamento</a>
        <a class="{{ request()->routeIs('profile', 'profile.*', 'account.delete') ? 'active' : '' }}" href="{{ route('profile') }}"><i data-feather="user"></i> Minha conta</a>
        <form class="ms-auto d-flex align-items-center" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary"><i data-feather="log-out"></i><span class="ms-1">Sair</span></button>
        </form>
    </div>
</nav>
