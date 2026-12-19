<nav class="mobile-bottom-nav d-md-none" aria-label="Navegação">
    <a href="{{ route('save.index') }}" class="nav-item {{ request()->routeIs('save.index', 'save.show') ? 'active' : '' }}"><i data-feather="archive"></i><span>Saves</span></a>
    <a href="{{ route('save.profile') }}" class="nav-item {{ request()->routeIs('save.profile') ? 'active' : '' }}"><i data-feather="activity"></i><span>Progresso</span></a>
    <a href="{{ route('devices.index') }}" class="nav-item {{ request()->routeIs('devices.*', 'device.*') ? 'active' : '' }}"><i data-feather="monitor"></i><span>Consoles</span></a>
    <a href="{{ route('settings.index') }}" class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}"><i data-feather="cloud"></i><span>Nuvem</span></a>
    <a href="{{ route('profile') }}" class="nav-item {{ request()->routeIs('profile', 'profile.*', 'account.delete') ? 'active' : '' }}"><i data-feather="user"></i><span>Conta</span></a>
</nav>
