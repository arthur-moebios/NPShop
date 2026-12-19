@extends('layouts.landing')

@section('title', 'Nintendo Switch: Guia Público e Seguro | NPShop')
@section('meta_description', 'Portal público com história, estatísticas e links oficiais sobre Nintendo Switch em formato seguro para políticas de publicidade.')
@section('canonical', route('site.switch.hub'))

@section('landing_content')
<section class="section">
    <div class="landing-page-container">
        <span class="nintendo-pill mb-3">Conteúdo editorial seguro</span>
        <h1 class="nintendo-title mb-3">Nintendo Switch: história, números e recursos oficiais</h1>
        <p class="nintendo-subtitle mb-4">
            Esta central reúne conteúdo informativo, educativo e politicamente seguro sobre o ecossistema Nintendo Switch,
            sem instruções de modificação, bypass ou distribuição de conteúdo protegido.
        </p>

        <div class="row g-3">
            <div class="col-lg-3 col-sm-6">
                <div class="landing-card nintendo-card h-100">
                    <h2 class="h6 fw-bold">História</h2>
                    <p class="text-muted small mb-3">Linha do tempo do lançamento global em 2017, evolução de hardware e principais marcos.</p>
                    <a href="{{ route('site.switch.history') }}" class="btn btn-nintendo-soft btn-sm">Ver história</a>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="landing-card nintendo-card h-100">
                    <h2 class="h6 fw-bold">Estatísticas</h2>
                    <p class="text-muted small mb-3">Dados com data-base pública: vendas de hardware, software e contexto de mercado.</p>
                    <a href="{{ route('site.switch.stats') }}" class="btn btn-nintendo-soft btn-sm">Ver estatísticas</a>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="landing-card nintendo-card h-100">
                    <h2 class="h6 fw-bold">Links úteis</h2>
                    <p class="text-muted small mb-3">Suporte oficial, contas, segurança infantil, assistência técnica e canais institucionais.</p>
                    <a href="{{ route('site.switch.safe-links') }}" class="btn btn-nintendo-soft btn-sm">Abrir links</a>
                </div>
            </div>
            <div class="col-lg-3 col-sm-6">
                <div class="landing-card nintendo-card h-100">
                    <h2 class="h6 fw-bold">Boas práticas</h2>
                    <p class="text-muted small mb-0">Foque em suporte oficial, compras legais e proteção de conta para uso sustentável da plataforma.</p>
                </div>
            </div>
        </div>

        <div class="landing-card nintendo-card mt-4">
            <h2 class="h5 fw-bold mb-3">Escopo editorial desta central</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <h3 class="h6 fw-bold">Inclui</h3>
                        <ul class="mb-0 text-muted ps-3">
                            <li>História do console e contexto da indústria.</li>
                            <li>Dados públicos com data explícita.</li>
                            <li>Recursos oficiais de suporte e segurança.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 border bg-light h-100">
                        <h3 class="h6 fw-bold">Não inclui</h3>
                        <ul class="mb-0 text-muted ps-3">
                            <li>Instruções para burlar licenças, DRM ou proteções.</li>
                            <li>Downloads de conteúdo protegido por direitos autorais.</li>
                            <li>Passos de modificação não autorizada de sistema.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
