<div class="mobile-bottom-nav d-md-none">
    @php
        $navUser = \Auth::user();
        $canPremiumLibraryNav = $navUser?->canAccessPremiumLibraryOnConsole() ?? false;
        $isSupporterNav = auth()->check() && \App\Models\Donation::where('user_id', auth()->id())
            ->where('status', 'approved')
            ->whereBetween('paid_at', [now()->subMonths(12), now()])
            ->exists();
        $isSuperAdminNav = $navUser?->isSuperAdmin() ?? false;
        $canSeeCreatorDashboard = ($navUser?->isDivulgador() ?? false) || $isSuperAdminNav;
        $adminSections = \App\Support\AdminGovernance::sectionsForUser($navUser);
        $routeExists = static fn (string $name): bool => \Illuminate\Support\Facades\Route::has($name);
    @endphp
    <!-- 1. Home -->
    <a href="{{ route('dashboard') }}" class="nav-item {{ Request::routeIs('dashboard') ? 'active' : '' }} position-relative">
        <i class="feather-sm" data-feather="home"></i>
        <span>Home</span>
        @if($isSupporterNav)
            <span class="supporter-dot position-absolute top-0 start-50 translate-middle"></span>
        @endif
    </a>

    <!-- 2. Jogos -->
    <a href="{{ route('game.index') }}" class="nav-item {{ Request::routeIs('game.*') ? 'active' : '' }}">
        <i class="feather-sm" data-feather="grid"></i>
        <span>Jogos</span>
    </a>

    <!-- 3. Biblioteca (atalho rapido) -->
    <a href="{{ $canPremiumLibraryNav ? route('shares.premium') : route('shares.community') }}" class="nav-item {{ Request::routeIs('shares.community') || Request::routeIs('shares.premium') ? 'active' : '' }}">
        <i class="feather-sm" data-feather="{{ $canPremiumLibraryNav ? 'star' : 'users' }}"></i>
        <span>{{ $canPremiumLibraryNav ? 'Premium' : 'Comunidade' }}</span>
    </a>

    <!-- 4. SCAN (Central e Grande) -->
    <a href="{{ route('devices.index') }}" class="nav-item scan-button {{ Request::routeIs('devices.index') ? 'active' : '' }}">
        <div class="scan-circle">
            <i class="fas fa-gamepad"></i>
        </div>
        <span>Consoles</span>
    </a>

    <!-- Amigos -->
    <a href="{{ route('friends.index') }}" class="nav-item {{ Request::routeIs('friends.index') ? 'active' : '' }}">
        <i class="feather-sm" data-feather="users"></i>
        <span>Amigos</span>
    </a>

    <!-- 5. Saves -->
    <a href="{{ route('save.index') }}" class="nav-item {{ Request::routeIs('save.*') ? 'active' : '' }}">
        <i class="feather-sm" data-feather="save"></i>
        <span>Saves</span>
    </a>

    <!-- 6. Settings -->
    <a href="{{ route('settings.index') }}" class="nav-item {{ Request::routeIs('settings.*') ? 'active' : '' }}">
        <i class="feather-sm" data-feather="settings"></i>
        <span>Ajustes</span>
    </a>

    <!-- 7. Outros -->
    <div class="nav-item more-menu-item" id="more-menu-trigger">
        <button type="button" class="nav-item-button more-menu-toggle" aria-expanded="false" aria-controls="mobile-more-panel">
            <i class="feather-sm" data-feather="menu"></i>
            <span>Outros</span>
        </button>
        <div id="mobile-more-panel" class="more-menu-panel {{ $adminSections->isNotEmpty() ? 'has-admin' : '' }}" hidden>
            <div class="more-menu-columns {{ $adminSections->isNotEmpty() ? 'has-admin' : '' }}">
                @if($adminSections->isNotEmpty())
                <div class="more-menu-column more-menu-column-admin">
                    @foreach($adminSections as $section)
                        <div class="more-menu-subheading">{{ $section['title'] }}</div>
                        @foreach($section['items'] as $item)
                            <a class="more-menu-link" href="{{ $routeExists($item['route']) ? route($item['route']) : 'javascript:void(0)' }}">
                                <i class="feather-sm me-2" data-feather="{{ $item['icon'] }}"></i> {{ $item['label'] }}
                            </a>
                        @endforeach
                    @endforeach
                </div>
                @endif

                <div class="more-menu-column more-menu-column-main">
                    @if($adminSections->isNotEmpty())
                    <div class="more-menu-heading">Público</div>
                    @endif
                    <a class="more-menu-link" href="{{ route('profile') }}">
                    <i class="feather-sm me-2" data-feather="user"></i> Meu Perfil
                    </a>
                    <a class="more-menu-link" href="{{ route('bandwidth.index') }}">
                    <i class="feather-sm me-2" data-feather="activity"></i> Minha Banda
                    </a>
                    <a class="more-menu-link" href="{{ route('app-updates.index') }}">
                    <i class="feather-sm me-2" data-feather="download-cloud"></i> Atualizações do App
                    </a>
                    @if($canSeeCreatorDashboard)
                    <a class="more-menu-link" href="{{ route('creator.dashboard') }}">
                    <i class="feather-sm me-2" data-feather="mic"></i> Painel Divulgador
                    </a>
                    @endif
                    <a class="more-menu-link" href="{{ route('plans.index') }}">
                    <i class="feather-sm me-2" data-feather="award"></i> Planos
                    </a>
                    <a class="more-menu-link" href="{{ route('donate.public') }}">
                    <i class="feather-sm me-2" data-feather="heart"></i> Doar
                    </a>
                    <a class="more-menu-link" href="{{ route('site.transparency') }}">
                    <i class="feather-sm me-2" data-feather="file-text"></i> Transparência
                    </a>
                    <a class="more-menu-link" href="{{ route('posts.index') }}">
                    <i class="feather-sm me-2" data-feather="message-circle"></i> Mural
                    </a>
                    <a class="more-menu-link" href="{{ route('games.requests.index') }}">
                    <i class="feather-sm me-2" data-feather="list"></i> Game Requests
                    </a>
                    <a class="more-menu-link" href="{{ route('inbox.index') }}">
                    <i class="feather-sm me-2" data-feather="send"></i> Inbox
                    </a>
                    <a class="more-menu-link" href="{{ route('support.tickets.index') }}">
                    <i class="feather-sm me-2" data-feather="life-buoy"></i> Meus Tickets
                    </a>
                    @if(auth()->check() && auth()->user()->isSuperAdmin())
                        <a class="more-menu-link" href="{{ route('admin.social.dashboard') }}">
                        <i class="feather-sm me-2" data-feather="trending-up"></i> Painel Social
                        </a>
                    @endif
                    <a class="more-menu-link" href="{{ route('cheats.manage') }}">
                    <i class="feather-sm me-2" data-feather="zap"></i> Cheats
                    </a>
                    @if(auth()->check() && auth()->user()->isSuperAdmin())
                        <a class="more-menu-link" href="{{ route('translations.manage') }}">
                        <i class="feather-sm me-2" data-feather="globe"></i> Traduções
                        </a>
                    @endif
                    <a class="more-menu-link" href="{{ route('tutorials.switch.app') }}">
                    <i class="feather-sm me-2" data-feather="download"></i> App para Switch
                    </a>
                    <a class="more-menu-link" href="https://discord.gg/tPGBesvz5G" target="_blank" rel="noopener">
                    <i class="feather-sm me-2" data-feather="message-square"></i> Discord
                    </a>
                </div>
            </div>

            <div class="more-menu-divider"></div>
            <div class="more-menu-footer">
                <a class="more-menu-link more-menu-link-danger" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form-mobile').submit();">
                    <i class="feather-sm me-2" data-feather="log-out"></i> Sair
                </a>
                <form id="logout-form-mobile" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --nps-mobile-bottom-nav-height: calc(70px + env(safe-area-inset-bottom));
        --nps-mobile-bottom-nav-space: calc(82px + env(safe-area-inset-bottom));
    }

    /* CSS para Mobile Bottom Nav */
    .mobile-bottom-nav {
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-around;
        align-items: center;
        height: var(--nps-mobile-bottom-nav-height);
        padding-bottom: max(0px, env(safe-area-inset-bottom));
        z-index: 10040 !important;
        box-shadow: 0 -4px 20px rgba(0,0,0,0.08);
        overflow: visible;
        top: auto !important;
        transform: none !important;
        filter: none !important;
        will-change: auto !important;
    }

    .mobile-bottom-nav .nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #64748b;
        text-decoration: none;
        font-size: 11px;
        font-weight: 500;
        flex: 1; /* Distribuição igual */
        height: 100%;
        position: relative;
        cursor: pointer;
        min-width: 0;
    }

    .mobile-bottom-nav .nav-item-button {
        appearance: none;
        background: transparent;
        border: 0;
        color: inherit;
        display: flex;
        flex: 1;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0;
        width: 100%;
        height: 100%;
        padding: 0 .1rem;
        font: inherit;
        line-height: inherit;
    }

    .mobile-bottom-nav .more-menu-badge {
        position: absolute;
        top: 7px;
        right: 8px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 999px;
        background: #ffedf0;
        color: #b42318;
        border: 1px solid rgba(255,255,255,.7);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .64rem;
        font-weight: 800;
        line-height: 1;
    }

    /* Ícones normais */
    .mobile-bottom-nav .nav-item svg,
    .mobile-bottom-nav .nav-item i {
        width: 22px;
        height: 22px;
        margin-bottom: 5px;
        transition: all 0.2s ease;
    }

    /* Item Ativo */
    .mobile-bottom-nav .nav-item.active {
        color: #2962ff;
    }
    .mobile-bottom-nav .nav-item.active svg,
    .mobile-bottom-nav .nav-item.active i {
        transform: translateY(-2px);
        stroke-width: 2.5px;
    }

    .supporter-dot {
        width: 10px;
        height: 10px;
        background: #22c55e;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 0 10px rgba(34, 197, 94, 0.4);
    }

    /* === BOTÃO DE SCAN CENTRAL === */
    .mobile-bottom-nav .scan-button {
        overflow: visible; /* Permite sair da caixa */
    }

    .mobile-bottom-nav .scan-button .scan-circle {
        position: absolute;
        top: -25px; /* Sobe para fora da barra */
        left: 50%;
        transform: translateX(-50%);
        background: #2962ff;
        width: 58px; /* Tamanho maior */
        height: 58px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        box-shadow: 0 8px 20px rgba(41, 98, 255, 0.5); /* Sombra difusa */
        border: 4px solid #fff; /* Borda grossa pra cortar a barra */
        transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        overflow: visible;
    }

    /* Hover/Active no botão scan */
    .mobile-bottom-nav .scan-button:active .scan-circle {
        transform: translateX(-50%) scale(0.95);
        box-shadow: 0 2px 10px rgba(41, 98, 255, 0.4);
    }

    .mobile-bottom-nav .scan-button i {
        font-size: 26px;
        width: auto !important;
        height: auto !important;
        margin: 0 !important;
        color: #ffffff !important;
        line-height: 1;
        display: block;
    }

    .mobile-bottom-nav .scan-button span {
        margin-top: 28px; /* Empurra o texto pra baixo pra não ficar em cima da bola */
        display: block;
    }

    /* === Menu 'Outros' (More) === */
    .mobile-bottom-nav .more-menu-panel {
        position: fixed;
        right: .5rem;
        left: .5rem;
        bottom: calc(84px + env(safe-area-inset-bottom));
        width: auto;
        max-width: calc(100vw - 1rem);
        padding: .75rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 1rem;
        box-shadow: 0 20px 45px rgba(15, 23, 42, .18);
        z-index: 10060;
        overflow: hidden;
        max-height: min(70vh, 640px);
        overflow-y: auto;
    }

    .mobile-bottom-nav .more-menu-panel.has-admin {
        width: auto;
        max-width: calc(100vw - 1rem);
    }

    .mobile-bottom-nav .more-menu-columns {
        display: block;
        width: 100%;
    }

    .mobile-bottom-nav .more-menu-columns.has-admin {
        display: flex;
        gap: .75rem;
        align-items: flex-start;
    }

    .mobile-bottom-nav .more-menu-column {
        min-width: 0;
        width: 100%;
    }

    .mobile-bottom-nav .more-menu-column-admin {
        flex: 0 0 calc(50% - .375rem);
        max-width: calc(50% - .375rem);
        padding-right: .35rem;
        border-right: 1px solid #e2e8f0;
    }

    .mobile-bottom-nav .more-menu-column-main {
        flex: 0 0 calc(50% - .375rem);
        max-width: calc(50% - .375rem);
        min-width: 0;
    }

    .mobile-bottom-nav .more-menu-heading {
        padding: 0 .35rem .4rem;
        font-size: .8rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #0f172a;
    }

    .mobile-bottom-nav .more-menu-subheading {
        padding: .5rem .35rem .25rem;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #64748b;
    }

    .mobile-bottom-nav .more-menu-link {
        display: flex;
        align-items: flex-start;
        min-height: 48px;
        padding: .6rem .65rem;
        border-radius: .8rem;
        color: #0f172a;
        text-decoration: none;
        white-space: normal;
        line-height: 1.25;
        font-size: .86rem;
        gap: .25rem;
    }

    .mobile-bottom-nav .more-menu-link-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 22px;
        height: 22px;
        padding: 0 .35rem;
        border-radius: 999px;
        background: rgba(230, 0, 18, .08);
        color: #e60012;
        font-size: .72rem;
        font-weight: 800;
        line-height: 1;
    }

    .mobile-bottom-nav .more-menu-link:hover,
    .mobile-bottom-nav .more-menu-link:focus {
        background: #f8fafc;
        color: #e60012;
    }

    .mobile-bottom-nav .more-menu-link-danger {
        color: #dc2626;
    }

    .mobile-bottom-nav .more-menu-divider {
        height: 1px;
        margin: .5rem 0;
        background: #e2e8f0;
    }

    .mobile-bottom-nav .more-menu-footer {
        width: 100%;
    }

    body[data-theme="dark"] .mobile-bottom-nav {
        background: var(--nps-theme-surface);
        border-top-color: var(--nps-theme-border);
        box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.35);
    }

    body[data-theme="dark"] .mobile-bottom-nav .nav-item,
    body[data-theme="dark"] .mobile-bottom-nav .nav-item-button {
        color: var(--nps-theme-text-soft);
    }

    body[data-theme="dark"] .mobile-bottom-nav .nav-item.active {
        color: #9fd0ff;
    }

    body[data-theme="dark"] .mobile-bottom-nav .scan-button .scan-circle {
        border-color: var(--nps-theme-surface);
        box-shadow: 0 8px 20px rgba(20, 86, 194, 0.5);
        background: linear-gradient(135deg, #1456c2 0%, #2f7de1 100%);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-panel {
        background: var(--nps-theme-surface);
        border-color: var(--nps-theme-border);
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.45);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-column-admin {
        border-right-color: var(--nps-theme-border);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-heading {
        color: var(--nps-theme-text);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-subheading {
        color: var(--nps-theme-text-soft);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-link {
        color: var(--nps-theme-text);
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-link:hover,
    body[data-theme="dark"] .mobile-bottom-nav .more-menu-link:focus {
        background: var(--nps-theme-surface-soft);
        color: #9fd0ff;
    }

    body[data-theme="dark"] .mobile-bottom-nav .more-menu-divider {
        background: var(--nps-theme-border);
    }

    /* Esconder Sidebar no Mobile (App Like) */
    @media (max-width: 767.98px) {
        .mobile-bottom-nav {
            width: 100%;
            max-width: 100vw;
            overflow: visible;
        }

        .mobile-bottom-nav .nav-item {
            min-width: 0;
            padding: 0 .1rem;
        }

        .mobile-bottom-nav .nav-item > span,
        .mobile-bottom-nav .nav-item-button span {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mobile-bottom-nav .more-menu-panel {
            right: .5rem !important;
            left: .5rem !important;
            max-width: calc(100vw - 1rem) !important;
        }

        /* Sidebar container */
        .left-sidebar {
            display: none !important;
        }
        /* Page wrapper full width */
        #main-wrapper .page-wrapper {
            margin-left: 0 !important;
            padding-bottom: var(--nps-mobile-bottom-nav-space) !important; /* Espaço para a nav */
        }
        /* Remove o botão de toggle da sidebar no header já que não tem sidebar */
        .nav-toggler, .sidebartoggler {
            display: none !important;
        }
        /* Ajuste fino do logo se precisar */
        header.topbar .navbar-header {
            width: 100% !important;
            justify-content: center;
        }
    }

    /* === Redesenho Switch (light + dark) === */
    .mobile-bottom-nav { border-top-left-radius: 22px; border-top-right-radius: 22px; }
    .mobile-bottom-nav a.nav-item:not(.scan-button) > i,
    .mobile-bottom-nav a.nav-item:not(.scan-button) > svg,
    .mobile-bottom-nav a.nav-item:not(.scan-button) > span { position: relative; z-index: 1; }
    .mobile-bottom-nav a.nav-item:not(.scan-button)::before {
        content: ''; position: absolute; top: 6px; left: 50%;
        transform: translateX(-50%) scale(.7);
        width: 48px; height: 32px; border-radius: 13px; background: transparent;
        transition: background .18s ease, transform .18s ease; z-index: 0;
    }
    .mobile-bottom-nav a.nav-item.active:not(.scan-button) { color: #e60012; }
    .mobile-bottom-nav a.nav-item.active:not(.scan-button)::before {
        background: rgba(230, 0, 18, .12); transform: translateX(-50%) scale(1);
    }
    .mobile-bottom-nav a.nav-item.active:not(.scan-button) i,
    .mobile-bottom-nav a.nav-item.active:not(.scan-button) svg { transform: translateY(-2px); }

    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav {
        background: #11151c; border-top-color: rgba(255, 255, 255, .08);
        box-shadow: 0 -6px 26px rgba(0, 0, 0, .45);
    }
    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav .nav-item { color: #aeb9c8; }
    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav a.nav-item.active:not(.scan-button) { color: #ff6b6b; }
    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav a.nav-item.active:not(.scan-button)::before { background: rgba(230, 0, 18, .24); }
    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav .more-menu-badge { background: rgba(230, 0, 18, .2); color: #ffb4b4; border-color: rgba(255, 255, 255, .1); }

    /* Barra flutuante Switch */
    .mobile-bottom-nav {
        left: 12px !important; right: 12px !important;
        bottom: calc(8px + env(safe-area-inset-bottom)) !important;
        height: 62px; padding-bottom: 0;
        border-radius: 26px; border: 1px solid #e8edf4;
        box-shadow: 0 12px 30px rgba(15, 23, 42, .20);
    }
    :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .mobile-bottom-nav { border-color: rgba(255, 255, 255, .08); }
</style>
<script>
    (function () {
        const trigger = document.getElementById('more-menu-trigger');
        if (!trigger) return;

        const button = trigger.querySelector('.more-menu-toggle');
        const panel = document.getElementById('mobile-more-panel');
        if (!button || !panel) return;

        const openPanel = function () {
            trigger.classList.add('is-open');
            panel.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            if (window.NPS && typeof window.NPS.safeFeatherReplace === 'function') {
                window.NPS.safeFeatherReplace(panel);
            }
        };

        const closePanel = function () {
            trigger.classList.remove('is-open');
            panel.hidden = true;
            button.setAttribute('aria-expanded', 'false');
        };

        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (trigger.classList.contains('is-open')) {
                closePanel();
            } else {
                openPanel();
            }
        });

        panel.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        document.addEventListener('click', function (event) {
            if (!trigger.contains(event.target)) {
                closePanel();
            }
        });

        window.addEventListener('resize', closePanel);
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closePanel();
            }
        });
    })();
</script>
<script>
(function () {
    if (localStorage.getItem('nps_nav_sound') === 'off') return;
    var ctx = null;
    function blip() {
        try {
            ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
            if (ctx.state === 'suspended') { ctx.resume(); }
            var o = ctx.createOscillator(), g = ctx.createGain();
            o.type = 'triangle';
            o.frequency.setValueAtTime(680, ctx.currentTime);
            g.gain.setValueAtTime(0.0001, ctx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.06, ctx.currentTime + 0.012);
            g.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.12);
            o.connect(g).connect(ctx.destination);
            o.start();
            o.stop(ctx.currentTime + 0.13);
        } catch (e) {}
    }
    document.querySelectorAll('.mobile-bottom-nav a.nav-item, .mobile-bottom-nav .nav-item-button').forEach(function (el) {
        el.addEventListener('pointerdown', blip, { passive: true });
    });
})();
</script>
