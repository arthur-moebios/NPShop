@php
    $hubGames = ($recentGames ?? collect())->take(8);
    $hubFeed = $socialFeed ?? [];
    $hubUser = auth()->user();
@endphp

@once
    <style>
        /* Tema claro (padrão) */
        .switch-hub {
            --hub-accent: #e60012;
            --hub-bg: radial-gradient(130% 120% at 0% 0%, rgba(230, 0, 18, .10), transparent 45%), linear-gradient(160deg, #ffffff 0%, #f4f7fb 75%);
            --hub-text: #0f172a;
            --hub-muted: #64748b;
            --hub-faint: #94a3b8;
            --hub-border: #e8edf4;
            --hub-pill: #f1f5f9;
            --hub-pill-border: #e2e8f0;
            --hub-hover: rgba(15, 23, 42, .05);
            --hub-rule: #eef2f7;
            --hub-tile-bg: #e9eef5;
            --hub-dot-ring: #f4f7fb;
            --hub-shadow: 0 16px 40px rgba(15, 23, 42, .10);

            border-radius: 26px;
            padding: 1.4rem 1.5rem 1.6rem;
            margin-bottom: 1.5rem;
            color: var(--hub-text);
            background: var(--hub-bg);
            box-shadow: var(--hub-shadow);
            border: 1px solid var(--hub-border);
        }
        /* Tema escuro */
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .switch-hub {
            --hub-bg: radial-gradient(130% 120% at 0% 0%, rgba(230, 0, 18, .22), transparent 45%), linear-gradient(160deg, #1c2230 0%, #12151c 70%);
            --hub-text: #eef2f7;
            --hub-muted: #aeb9c8;
            --hub-faint: #8b97a8;
            --hub-border: rgba(255, 255, 255, .08);
            --hub-pill: rgba(255, 255, 255, .07);
            --hub-pill-border: rgba(255, 255, 255, .1);
            --hub-hover: rgba(255, 255, 255, .07);
            --hub-rule: rgba(255, 255, 255, .05);
            --hub-tile-bg: #0b0e13;
            --hub-dot-ring: #161b25;
            --hub-shadow: 0 24px 54px rgba(8, 11, 18, .35);
            border-color: var(--hub-border);
        }

        .switch-hub-bar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.1rem; }
        .switch-hub-bar .hb-title { font-size: 1.05rem; font-weight: 800; letter-spacing: -.01em; display: flex; align-items: center; gap: .55rem; }
        .switch-hub-bar .hb-title i { color: var(--hub-accent); }
        .hb-profile { display: flex; align-items: center; gap: .5rem; color: var(--hub-text); text-decoration: none; padding: .3rem .6rem; border-radius: 999px; background: var(--hub-pill); border: 1px solid var(--hub-pill-border); transition: filter .15s ease; }
        .hb-profile:hover { filter: brightness(.96); color: var(--hub-text); }
        .hb-profile img { width: 28px; height: 28px; border-radius: 999px; object-fit: cover; }
        .hb-profile span { font-size: .82rem; font-weight: 600; }

        .hub-rail { display: flex; gap: .85rem; overflow-x: auto; padding: .2rem .1rem 1rem; scroll-snap-type: x mandatory; }
        .hub-rail::-webkit-scrollbar { height: 6px; }
        .hub-rail::-webkit-scrollbar-thumb { background: var(--hub-pill-border); border-radius: 999px; }
        .hub-tile { flex: 0 0 auto; width: 116px; scroll-snap-align: start; text-decoration: none; color: var(--hub-muted); }
        .hub-tile-art { width: 116px; height: 116px; border-radius: 18px; overflow: hidden; background: var(--hub-tile-bg); border: 2px solid transparent; transition: transform .16s ease, border-color .16s ease, box-shadow .16s ease; }
        .hub-tile-art img { width: 100%; height: 100%; object-fit: cover; }
        .hub-tile:hover .hub-tile-art, .hub-tile:focus-visible .hub-tile-art { transform: translateY(-4px); border-color: var(--hub-accent); box-shadow: 0 12px 26px rgba(230, 0, 18, .35); }
        .hub-tile span { display: block; font-size: .74rem; margin-top: .45rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        .hub-feed-head { font-size: .7rem; text-transform: uppercase; letter-spacing: .14em; color: var(--hub-faint); font-weight: 800; margin: .4rem 0 .7rem; }
        .hub-feed-item { display: flex; align-items: center; gap: .8rem; padding: .65rem .7rem; border-radius: 14px; color: var(--hub-text); transition: background .15s ease; }
        .hub-feed-item:hover { background: var(--hub-hover); }
        .hub-feed-item + .hub-feed-item { border-top: 1px solid var(--hub-rule); }
        .hub-feed-main { display: flex; align-items: center; gap: .8rem; flex: 1 1 auto; min-width: 0; text-decoration: none; color: inherit; }
        .hub-av { width: 40px; height: 40px; border-radius: 999px; object-fit: cover; flex: 0 0 auto; background: var(--hub-tile-bg); display: block; }
        .hub-av-wrap { position: relative; flex: 0 0 auto; }
        .hub-online-dot { position: absolute; bottom: 0; right: 0; width: 12px; height: 12px; border-radius: 50%; background: #22c55e; border: 2px solid var(--hub-dot-ring); box-shadow: 0 0 6px rgba(34, 197, 94, .5); }
        .hub-feed-body { flex: 1 1 auto; min-width: 0; }
        .hub-feed-body .line { font-size: .85rem; line-height: 1.25; }
        .hub-feed-body .line b { font-weight: 700; }
        .hub-game { display: inline-block; font-size: .72rem; font-weight: 700; color: var(--hub-text); background: var(--hub-pill); border-radius: 7px; padding: .05rem .4rem; margin-left: .15rem; }
        .hub-feed-body small { color: var(--hub-faint); font-size: .72rem; }
        .hub-ev-icon { flex: 0 0 auto; width: 30px; height: 30px; border-radius: 9px; display: grid; place-items: center; font-size: .9rem; color: #fff; }
        .hub-ev-icon.type-achievement { background: linear-gradient(135deg, #f5c33b, #e09e0b); }
        .hub-ev-icon.type-progress { background: linear-gradient(135deg, #e60012, #ff5a3c); }
        .hub-ev-icon.type-post { background: linear-gradient(135deg, #6d28d9, #8b5cf6); }
        .hub-ev-icon.type-library { background: linear-gradient(135deg, #16a34a, #22c55e); }
        .hub-react { flex: 0 0 auto; display: inline-flex; align-items: center; gap: .25rem; background: var(--hub-pill); border: 1px solid var(--hub-pill-border); color: var(--hub-muted); border-radius: 999px; padding: .25rem .55rem; font-size: .78rem; cursor: pointer; transition: filter .15s ease, color .15s ease, transform .1s ease; }
        .hub-react:hover { filter: brightness(.97); }
        .hub-react.on { background: rgba(230, 0, 18, .16); border-color: rgba(230, 0, 18, .45); color: #e60012; }
        .hub-react:active { transform: scale(.92); }
        .hub-react-wrap { position: relative; flex: 0 0 auto; }
        .hub-react-face { font-size: .95rem; line-height: 1; }
        .hub-react-pop { position: absolute; bottom: calc(100% + 6px); right: 0; display: none; gap: .05rem; padding: .25rem; border-radius: 999px; background: var(--hub-pill); border: 1px solid var(--hub-pill-border); box-shadow: 0 10px 24px rgba(0, 0, 0, .28); z-index: 5; }
        .hub-react-wrap.open .hub-react-pop { display: flex; }
        .hub-react-opt { border: none; background: transparent; cursor: pointer; font-size: 1.15rem; line-height: 1; padding: .2rem .28rem; border-radius: 999px; transition: transform .1s ease, background .15s ease; }
        .hub-react-opt:hover { transform: scale(1.25); }
        .hub-react-opt.sel { background: rgba(230, 0, 18, .15); }
        .hub-news { display: grid; gap: .4rem; margin-bottom: 1.1rem; }
        .hub-news-item { display: flex; align-items: center; gap: .7rem; padding: .6rem .7rem; border-radius: 12px; text-decoration: none; color: var(--hub-text); background: var(--hub-pill); border: 1px solid var(--hub-pill-border); transition: filter .15s ease; }
        .hub-news-item:hover { filter: brightness(.97); }
        .hub-news-ico { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; color: #fff; background: linear-gradient(135deg, #e60012, #ff5a3c); flex: 0 0 auto; }
        .hub-news-body { min-width: 0; }
        .hub-news-body .t { font-size: .85rem; font-weight: 700; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .hub-news-body small { color: var(--hub-faint); font-size: .72rem; }
        .hub-empty { color: var(--hub-faint); font-size: .85rem; padding: .8rem; border: 1px dashed var(--hub-pill-border); border-radius: 14px; text-align: center; }
        .hub-empty a { color: var(--hub-accent); font-weight: 600; }
        .hub-feed-loading { text-align: center; color: var(--hub-faint); font-size: .8rem; padding: .6rem; }

        /* Barra de saudação estilo Home do Switch */
        .hb-greet { display: flex; align-items: center; gap: .7rem; min-width: 0; }
        .hb-greet-av { width: 46px; height: 46px; border-radius: 999px; object-fit: cover; border: 2px solid var(--hub-pill-border); flex: 0 0 auto; }
        .hb-greet-hi { font-size: 1.18rem; font-weight: 900; letter-spacing: -.01em; color: var(--hub-text); line-height: 1.1; }
        .hb-greet-sub { font-size: .76rem; color: var(--hub-faint); font-weight: 600; text-transform: capitalize; }
        .hb-clock { margin-left: .2rem; font-size: 1.05rem; font-weight: 800; color: var(--hub-muted); font-variant-numeric: tabular-nums; padding: .25rem .7rem; border-radius: 999px; background: var(--hub-pill); border: 1px solid var(--hub-pill-border); }
        @media (max-width: 575px) { .hb-clock { display: none; } .hb-greet-hi { font-size: 1.02rem; } }

        /* Trilha de jogos "feature" (linha grande estilo Home do Switch) */
        .hub-rail-label { font-size: .82rem; font-weight: 800; color: var(--hub-text); display: flex; align-items: center; gap: .45rem; margin: .2rem 0 .65rem; }
        .hub-rail-label i { color: var(--hub-accent); }
        .hub-rail-label a { margin-left: auto; font-size: .72rem; font-weight: 700; color: var(--hub-muted); text-decoration: none; }
        .hub-rail-label a:hover { color: var(--hub-accent); }
        .hub-rail-feature .hub-tile, .hub-rail-feature .hub-tile-art { width: 152px; }
        .hub-rail-feature .hub-tile-art { height: 152px; border-radius: 22px; box-shadow: 0 12px 28px rgba(15, 23, 42, .16); }
        .hub-rail-feature .hub-tile span { font-size: .8rem; font-weight: 700; color: var(--hub-text); }

        @media (max-width: 575px) { .switch-hub { padding: 1.1rem; border-radius: 20px; } .hub-tile, .hub-tile-art { width: 96px; } .hub-tile-art { height: 96px; } .hub-rail-feature .hub-tile, .hub-rail-feature .hub-tile-art { width: 126px; } .hub-rail-feature .hub-tile-art { height: 126px; } }
    </style>
@endonce

<section class="switch-hub" aria-label="{{ __('Hub') }}">
    @php
        $hubHour = (int) now()->format('G');
        $hubGreet = $hubHour < 12 ? __('Bom dia') : ($hubHour < 18 ? __('Boa tarde') : __('Boa noite'));
        $hubFirst = $hubUser ? (explode(' ', trim((string) $hubUser->name))[0] ?? '') : '';
    @endphp
    <div class="switch-hub-bar">
        <div class="hb-greet">
            @if($hubUser)
                <img class="hb-greet-av" src="{{ $hubUser->avatar_url ?? asset('assets/logo.png') }}" alt="" onerror="this.src='{{ asset('assets/logo.png') }}'">
            @endif
            <div style="min-width:0">
                <div class="hb-greet-hi">{{ $hubGreet }}{{ $hubFirst !== '' ? ', ' . $hubFirst : '' }} 👋</div>
                <div class="hb-greet-sub">{{ now()->translatedFormat('l, d \d\e F') }}</div>
            </div>
            <span class="hb-clock" data-hub-clock>{{ now()->format('H:i') }}</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a class="hb-profile" href="{{ route('wishlist.index') }}">
                <i class="bi bi-heart-fill"></i><span>{{ __('Desejos') }}</span>
            </a>
            <a class="hb-profile" href="{{ route('friends.index') }}">
                <i class="bi bi-people-fill"></i><span>{{ __('Amigos') }}</span>
            </a>
            @if($hubUser)
                <a class="hb-profile" href="{{ route('player.profile', $hubUser->id) }}">
                    <img src="{{ $hubUser->avatar_url ?? asset('assets/logo.png') }}" alt="{{ $hubUser->name }}"
                         onerror="this.src='{{ asset('assets/logo.png') }}'">
                    <span>{{ __('Perfil') }}</span>
                </a>
            @endif
        </div>
    </div>

    @if($hubGames->isNotEmpty())
        <div class="hub-rail-label">
            <i class="bi bi-controller"></i>{{ __('Sua biblioteca') }}
            <a href="{{ route('shares.community') }}">{{ __('Ver tudo') }} <i class="bi bi-chevron-right"></i></a>
        </div>
        <div class="hub-rail hub-rail-feature">
            @foreach($hubGames as $g)
                <a class="hub-tile" href="{{ isset($g->id) ? route('game.show', $g->id) : '#' }}" title="{{ $g->title ?? '' }}">
                    <div class="hub-tile-art">
                        <img src="{{ $g->image_url ?? ($g->image ?? asset('assets/nogameimage.jpg')) }}" alt="{{ $g->title ?? '' }}"
                             loading="lazy" onerror="this.src='{{ asset('assets/nogameimage.jpg') }}'">
                    </div>
                    <span>{{ $g->title ?? $g->titleid ?? '—' }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @php $hubNew = ($recentCatalogGames ?? collect())->take(10); @endphp
    @if($hubNew->isNotEmpty())
        <div class="hub-feed-head">{{ __('Novidades no catálogo') }}</div>
        <div class="hub-rail">
            @foreach($hubNew as $g)
                <a class="hub-tile" href="{{ route('shares.community.show', ['titleId' => $g->titleid]) }}" title="{{ $g->title ?? '' }}">
                    <div class="hub-tile-art">
                        <img src="{{ $g->image_url ?? ($g->image ?? asset('assets/nogameimage.jpg')) }}" alt="{{ $g->title ?? '' }}"
                             loading="lazy" onerror="this.src='{{ asset('assets/nogameimage.jpg') }}'">
                    </div>
                    <span>{{ $g->title ?? $g->titleid ?? '—' }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @php $hubNews = ($announcementPosts ?? collect())->take(5); @endphp
    @if($hubNews->isNotEmpty())
        <div class="hub-feed-head">{{ __('Notícias') }}</div>
        <div class="hub-news">
            @foreach($hubNews as $post)
                <a class="hub-news-item" href="{{ route('posts.show', $post->id) }}">
                    <span class="hub-news-ico"><i class="bi bi-megaphone-fill"></i></span>
                    <div class="hub-news-body">
                        <div class="t">{{ $post->title ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body), 70) }}</div>
                        <small>{{ optional($post->user)->name }} · {{ optional($post->created_at)?->diffForHumans() }}</small>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <div class="hub-feed-head">{{ __('Atividade dos amigos') }}</div>
    <div class="hub-feed-list" data-feed-list
         data-feed-url="{{ route('activity.feed') }}"
         data-feed-offset="{{ count($hubFeed) }}">
        @forelse($hubFeed as $e)
            @include('home.partials.activity_item', ['e' => $e])
        @empty
            <div class="hub-empty">
                {{ __('Siga outros jogadores para ver as conquistas e novidades deles aqui.') }}
                <a href="{{ route('posts.index') }}">{{ __('Ir ao mural') }}</a>
            </div>
        @endforelse
    </div>
    @if(count($hubFeed) >= 25)
        <div class="hub-feed-sentinel" data-feed-sentinel></div>
        <div class="hub-feed-loading" data-feed-loading hidden>{{ __('Carregando…') }}</div>
    @endif
</section>

@once
<script>
// Relógio ao vivo (Home do Switch)
(function () {
    var el = document.querySelector('[data-hub-clock]');
    if (!el) return;
    function tick() {
        var d = new Date();
        el.textContent = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }
    tick();
    setInterval(tick, 15000);
})();
(function () {
    const TYPES = { like: '👍', love: '❤️', fire: '🔥', trophy: '🏆', wow: '😮' };
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function sendReact(btn, type, wrap) {
        const url = btn.getAttribute('data-react-url');
        if (!url || btn.dataset.busy) return;
        btn.dataset.busy = '1';
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ type }),
        })
            .then((r) => r.json())
            .then((d) => {
                const vr = d.viewer_reaction || null;
                btn.classList.toggle('on', !!vr);
                const face = btn.querySelector('.hub-react-face');
                if (face) face.textContent = vr ? (TYPES[vr] || '❤️') : '🤍';
                const c = btn.querySelector('.hub-react-count');
                if (c) c.textContent = d.count ?? 0;
                if (wrap) wrap.querySelectorAll('.hub-react-opt').forEach((o) => o.classList.toggle('sel', o.getAttribute('data-type') === vr));
            })
            .catch(() => {})
            .finally(() => { delete btn.dataset.busy; if (wrap) wrap.classList.remove('open'); });
    }

    document.addEventListener('click', function (ev) {
        const opt = ev.target.closest('.hub-react-opt');
        if (opt) {
            ev.preventDefault();
            const wrap = opt.closest('.hub-react-wrap');
            const btn = wrap && wrap.querySelector('.hub-react');
            if (btn) sendReact(btn, opt.getAttribute('data-type'), wrap);
            return;
        }
        const trigger = ev.target.closest('.hub-react');
        if (trigger) {
            ev.preventDefault();
            const wrap = trigger.closest('.hub-react-wrap');
            document.querySelectorAll('.hub-react-wrap.open').forEach((w) => { if (w !== wrap) w.classList.remove('open'); });
            if (wrap) wrap.classList.toggle('open');
            return;
        }
        document.querySelectorAll('.hub-react-wrap.open').forEach((w) => w.classList.remove('open'));
    });
})();
</script>
@endonce

@once
<script>
(function () {
    const list = document.querySelector('[data-feed-list]');
    const sentinel = document.querySelector('[data-feed-sentinel]');
    if (!list || !sentinel || !('IntersectionObserver' in window)) return;
    const loading = document.querySelector('[data-feed-loading]');
    const url = list.getAttribute('data-feed-url');
    let offset = parseInt(list.getAttribute('data-feed-offset') || '0', 10);
    let done = false;
    let busy = false;

    function load() {
        if (busy || done) return;
        busy = true;
        if (loading) loading.hidden = false;
        fetch(url + (url.includes('?') ? '&' : '?') + 'offset=' + offset, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((r) => r.json())
            .then((d) => {
                if (d.html && d.html.trim()) {
                    list.insertAdjacentHTML('beforeend', d.html);
                    offset += (d.count || 0);
                }
                if (!d.count || d.count < (d.limit || 0)) { done = true; observer.disconnect(); }
            })
            .catch(() => { done = true; })
            .finally(() => { busy = false; if (loading) loading.hidden = true; });
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) load(); });
    }, { rootMargin: '250px' });
    observer.observe(sentinel);
})();
</script>
@endonce
