@extends('layouts.admin')
@section('title', __('Amigos'))

@section('content')
    @php
        $followingSet = $following->pluck('id')->flip();
        $renderUser = function ($u) use ($followingSet) {
            return [$u, $followingSet->has($u->id)];
        };
    @endphp

    <style>
        .friends-wrap { max-width: 1000px; margin: 0 auto; }
        .friends-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.2rem; }
        .friends-head h1 { font-size: 1.4rem; font-weight: 800; margin: 0; }
        .friends-section { margin-bottom: 1.6rem; }
        .friends-section > h2 { font-size: .72rem; text-transform: uppercase; letter-spacing: .14em; color: #94a3b8; font-weight: 800; margin: 0 0 .7rem; display: flex; align-items: center; gap: .5rem; }
        .friends-section > h2 .pill { background: #eef2f7; color: #475569; border-radius: 999px; padding: .05rem .5rem; font-size: .7rem; }
        .friend-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: .7rem; }
        .friend-card { display: flex; align-items: center; gap: .7rem; border: 1px solid #e8edf4; border-radius: 14px; background: #fff; padding: .65rem .75rem; }
        .friend-card img { width: 46px; height: 46px; border-radius: 999px; object-fit: cover; background: #0f172a; flex: 0 0 auto; display: block; }
        .friend-av { position: relative; flex: 0 0 auto; }
        .friend-av .friend-online { position: absolute; bottom: 1px; right: 1px; width: 12px; height: 12px; border-radius: 50%; background: #22c55e; border: 2px solid #fff; box-shadow: 0 0 6px rgba(34,197,94,.5); }
        .friend-card .info { min-width: 0; flex: 1 1 auto; }
        .friend-card .nm { font-weight: 700; color: #0f172a; text-decoration: none; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
        .friend-card .nm:hover { color: #e60012; }
        .friend-card .sub { font-size: .72rem; color: #94a3b8; }
        .friend-actions { flex: 0 0 auto; display: flex; gap: .35rem; }
        .btn-follow { border: none; border-radius: 999px; padding: .3rem .8rem; font-size: .78rem; font-weight: 700; cursor: pointer; }
        .btn-follow.add { background: #e60012; color: #fff; }
        .btn-follow.rm { background: #eef2f7; color: #475569; }
        .btn-follow.ok { background: #16a34a; color: #fff; }
        .btn-follow.no { background: #fff; color: #b91c1c; border: 1px solid #fecaca; }
        .friends-empty { color: #94a3b8; font-size: .85rem; border: 1px dashed #d6deea; border-radius: 14px; padding: 1.2rem; text-align: center; }

        /* Tema escuro */
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friends-head h1 { color: #eef2f7; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friends-section > h2 .pill { background: rgba(255,255,255,.08); color: #aeb9c8; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friend-card { background: #161b25; border-color: rgba(255,255,255,.08); }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friend-card .nm { color: #eef2f7; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .btn-follow.rm { background: rgba(255,255,255,.08); color: #cbd5e1; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .btn-follow.no { background: transparent; color: #fca5a5; border-color: rgba(248,113,113,.4); }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friends-empty { border-color: rgba(255,255,255,.14); }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .friend-av .friend-online { border-color: #161b25; }
    </style>

    <div class="container py-3 friends-wrap">
        <div class="friends-head">
            <h1><i class="bi bi-people-fill text-danger me-2"></i>{{ __('Amigos') }}</h1>
            <a href="{{ route('posts.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-chat-square-text me-1"></i>{{ __('Ir ao mural') }}
            </a>
        </div>

        @if($pendingRequests->isNotEmpty())
            <div class="friends-section">
                <h2>{{ __('Pedidos para te seguir') }} <span class="pill">{{ $pendingRequests->count() }}</span></h2>
                <div class="friend-grid">
                    @foreach($pendingRequests as $req)
                        @php($f = $req->follower)
                        @if($f)
                            <div class="friend-card">
                                <span class="friend-av">
                                    <img src="{{ $f->avatar_url ?? asset('assets/logo.png') }}" alt="{{ $f->name }}" onerror="this.src='{{ asset('assets/logo.png') }}'">
                                    @if(\App\Support\Presence::isOnline((int) $f->id))<span class="friend-online" title="{{ __('Online') }}"></span>@endif
                                </span>
                                <div class="info">
                                    <a class="nm" href="{{ route('player.profile', $f->id) }}">{{ $f->name }}</a>
                                    <div class="sub">{{ __('quer te seguir') }}</div>
                                </div>
                                <div class="friend-actions">
                                    <form method="POST" action="{{ route('posts.follow-requests.approve', [auth()->id(), $req->id]) }}">
                                        @csrf
                                        <button class="btn-follow ok" type="submit">{{ __('Aceitar') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('posts.follow-requests.destroy', [auth()->id(), $req->id]) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn-follow no" type="submit">{{ __('Recusar') }}</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="friends-section">
            <h2>{{ __('Seguindo') }} <span class="pill">{{ $following->count() }}</span></h2>
            @if($following->isNotEmpty())
                <div class="friend-grid">
                    @foreach($following as $u)
                        <div class="friend-card">
                            <span class="friend-av">
                                <img src="{{ $u->avatar_url ?? asset('assets/logo.png') }}" alt="{{ $u->name }}" onerror="this.src='{{ asset('assets/logo.png') }}'">
                                @if(\App\Support\Presence::isOnline((int) $u->id))<span class="friend-online" title="{{ __('Online') }}"></span>@endif
                            </span>
                            <div class="info">
                                <a class="nm" href="{{ route('player.profile', $u->id) }}">{{ $u->name }}</a>
                                <div class="sub">{{ __('você segue') }}</div>
                            </div>
                            <div class="friend-actions">
                                <form method="POST" action="{{ route('posts.follow', $u->id) }}">
                                    @csrf
                                    <button class="btn-follow rm" type="submit">{{ __('Deixar de seguir') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="friends-empty">{{ __('Você ainda não segue ninguém. Veja as sugestões abaixo.') }}</div>
            @endif
        </div>

        <div class="friends-section">
            <h2>{{ __('Seguidores') }} <span class="pill">{{ $followers->count() }}</span></h2>
            @if($followers->isNotEmpty())
                <div class="friend-grid">
                    @foreach($followers as $u)
                        <div class="friend-card">
                            <span class="friend-av">
                                <img src="{{ $u->avatar_url ?? asset('assets/logo.png') }}" alt="{{ $u->name }}" onerror="this.src='{{ asset('assets/logo.png') }}'">
                                @if(\App\Support\Presence::isOnline((int) $u->id))<span class="friend-online" title="{{ __('Online') }}"></span>@endif
                            </span>
                            <div class="info">
                                <a class="nm" href="{{ route('player.profile', $u->id) }}">{{ $u->name }}</a>
                                <div class="sub">{{ $followingSet->has($u->id) ? __('vocês se seguem') : __('te segue') }}</div>
                            </div>
                            <div class="friend-actions">
                                @unless($followingSet->has($u->id))
                                    <form method="POST" action="{{ route('posts.follow', $u->id) }}">
                                        @csrf
                                        <button class="btn-follow add" type="submit">{{ __('Seguir de volta') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="friends-empty">{{ __('Ninguém te segue ainda. Compartilhe suas conquistas no mural!') }}</div>
            @endif
        </div>

        @if($suggestions->isNotEmpty())
            <div class="friends-section">
                <h2>{{ __('Sugestões') }}</h2>
                <div class="friend-grid">
                    @foreach($suggestions as $u)
                        <div class="friend-card">
                            <span class="friend-av">
                                <img src="{{ $u->avatar_url ?? asset('assets/logo.png') }}" alt="{{ $u->name }}" onerror="this.src='{{ asset('assets/logo.png') }}'">
                                @if(\App\Support\Presence::isOnline((int) $u->id))<span class="friend-online" title="{{ __('Online') }}"></span>@endif
                            </span>
                            <div class="info">
                                <a class="nm" href="{{ route('player.profile', $u->id) }}">{{ $u->name }}</a>
                                <div class="sub">{{ trans_choice('{0}sem seguidores|{1}:count seguidor|[2,*]:count seguidores', (int) ($u->followers_count ?? 0), ['count' => (int) ($u->followers_count ?? 0)]) }}</div>
                            </div>
                            <div class="friend-actions">
                                <form method="POST" action="{{ route('posts.follow', $u->id) }}">
                                    @csrf
                                    <button class="btn-follow add" type="submit">{{ __('Seguir') }}</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
