@extends('layouts.landing')

@section('title', 'Mod Packs NPShop')
@section('meta_description', 'Catálogo de Mod Packs validados para instalação via homebrew, organizados por TitleID e BuildID.')
@section('canonical', route('mods.public'))

@push('landing_styles')
<style>
    .mods-hero { background: linear-gradient(135deg, #1e293b 0%, #4f46e5 55%, #818cf8 100%); }
    .mod-card-wrapper .card { border-radius: 12px; overflow: hidden; border: 1px solid #e5e7eb !important; transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease; }
    .mod-card-wrapper .card:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(15, 23, 42, .14) !important; border-color: #c7d2fe !important; }
    .mod-card-wrapper img { transition: opacity .2s; }
    .mod-card-wrapper:hover img { opacity: .95; }
    .mod-card-kicker { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:.75rem; }
    .mod-card-kicker .chip { display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; padding:.34rem .6rem; background:#f3f7fb; border:1px solid #dce7f2; color:#334155; font-size:.75rem; font-weight:700; line-height:1; text-decoration:none; }
</style>
@endpush

@section('landing_content')
<section class="section mods-hero text-white">
    <div class="container-fluid px-4">
        <div class="landing-page-container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-5 fw-bold text-white">Mod Packs para Switch</h1>
                    <p class="lead text-white-50 mb-4">Coleções de modificações prontas para uso. O instalador NPShop detecta automaticamente a compatibilidade com seu jogo e versão.</p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('login') }}" class="btn btn-light btn-pill px-4">Entrar</a>
                        @if(auth()->check() && auth()->user()->isSuperAdmin())
                            <a href="{{ route('admin.mod-packs.index') }}" class="btn btn-outline-light btn-pill px-4">Gerenciar Mods</a>
                        @endif
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <i class="bi bi-box-seam-fill text-white-50" style="font-size: 10rem;"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section-sm bg-light border-bottom">
    <div class="container-fluid px-4">
        <div class="landing-page-container">
            <div class="row g-3">
                <div class="col-lg-12">
                    <form action="{{ route('mods.public') }}" method="GET" class="row g-2">
                        <div class="col-md-10">
                            <input type="text" name="q" value="{{ $searchTerm ?? '' }}" class="form-control form-control-lg" placeholder="Buscar por nome do mod, jogo ou TitleID">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button class="btn btn-primary btn-lg">Buscar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-4">
        <div class="landing-page-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 fw-bold mb-1">Mods Disponíveis</h2>
                    <p class="text-muted small mb-0">Total de {{ $packs->total() }} pacotes encontrados.</p>
                </div>
            </div>

            <div class="row g-4">
                @forelse($packs as $pack)
                    @php
                        $titleId = $pack->base_title_id;
                        $assets = nps_resolve_game_assets($titleId, 'Switch');
                        $gameLabel = \App\Models\Game::resolveTitleByTitleId($titleId, $pack->name);
                    @endphp
                    <div class="col-sm-6 col-md-4 col-lg-3 mod-card-wrapper">
                        <div class="card h-100 shadow-sm border">
                            <div class="position-relative">
                                <div class="ratio ratio-1x1">
                                    <img src="{{ $assets['image'] }}" class="card-img-top object-fit-cover" alt="{{ $gameLabel }}" loading="lazy"
                                         onerror="this.onerror=null;this.src='{{ asset('assets/nogameimage.jpg') }}';">
                                </div>
                                <div class="position-absolute top-0 start-0 m-2">
                                    <span class="badge bg-indigo text-white small">Mod Pack</span>
                                </div>
                            </div>
                            <div class="card-body d-flex flex-column p-3">
                                <h6 class="card-title fw-bold mb-1 text-truncate">{{ $pack->name }}</h6>
                                <div class="small text-muted mb-2">
                                    <code>{{ $titleId }}</code>
                                </div>
                                <p class="small text-muted mb-3 flex-grow-1">
                                    {{ \Illuminate\Support\Str::limit($pack->description, 100) }}
                                </p>
                                <div class="mod-card-kicker">
                                    <span class="chip"><i class="bi bi-tag"></i> {{ $pack->version }}</span>
                                    <span class="chip"><i class="bi bi-cpu"></i> {{ count($pack->target_build_ids ?? []) }} BIDs</span>
                                </div>
                                <button class="btn btn-outline-primary btn-sm w-100 mt-2" data-bs-toggle="modal" data-bs-target="#mod-modal-{{ $pack->id }}">
                                    Ver detalhes
                                </button>
                                <a href="{{ route('mods.public.title', ['titleId' => $titleId]) }}" class="btn btn-link btn-sm w-100 mt-1">
                                    Ver todos deste TitleID
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Detalhes -->
                    <div class="modal fade" id="mod-modal-{{ $pack->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">{{ $pack->name }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-4">
                                        <div class="col-md-4">
                                            <img src="{{ $assets['image'] }}" class="img-fluid rounded border shadow-sm mb-3" alt="{{ $gameLabel }}">
                                            <div class="d-grid gap-2">
                                                <div class="p-2 bg-light border rounded small">
                                                    <strong>TitleID:</strong><br>
                                                    <code>{{ $pack->base_title_id }}</code>
                                                </div>
                                                <div class="p-2 bg-light border rounded small">
                                                    <strong>Versão:</strong><br>
                                                    {{ $pack->version }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <h6 class="fw-bold mb-2">Descrição</h6>
                                            <p class="text-muted">{{ $pack->description ?: 'Sem descrição disponível.' }}</p>

                                            @if(!empty($pack->target_build_ids))
                                                <h6 class="fw-bold mb-2">Build IDs Compatíveis</h6>
                                                <div class="d-flex flex-wrap gap-1 mb-3">
                                                    @foreach($pack->target_build_ids as $bid)
                                                        <span class="badge bg-dark">{{ $bid }}</span>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if(!empty($pack->install_instructions))
                                                <h6 class="fw-bold mb-2">Instruções de Instalação</h6>
                                                <ul class="small text-muted">
                                                    @foreach($pack->install_instructions as $instruction)
                                                        <li>{{ $instruction }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                                    <a href="{{ route('login') }}" class="btn btn-primary">Instalar via App</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="bi bi-box-seam display-1 opacity-25"></i>
                        <p class="mt-3">Nenhum mod pack encontrado.</p>
                    </div>
                @endforelse
            </div>

            <div class="mt-5 d-flex justify-content-center">
                {{ $packs->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</section>
@endsection
