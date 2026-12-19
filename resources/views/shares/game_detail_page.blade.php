@extends('layouts.admin')

@section('page-title', $game->title ?: $game->titleid)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route($backRoute) }}">{{ $backLabel ?? ($isPremium ? __('Biblioteca Premium') : __('Biblioteca Comunitária')) }}</a></li>
    <li class="breadcrumb-item active">{{ __('Detalhes do jogo') }}</li>
@endsection

@section('content')
<style>
    .detail-page-shell .detail-modal-close { display: none !important; }
    .detail-page-shell .modal-content { border-radius: 28px; min-height: auto; max-height: none; height: auto; }
    .detail-page-shell .detail-modal-shell {
        height: auto;
        min-height: 100%;
        max-height: none;
        position: relative;
        border-radius: 28px;
        overflow: visible;
        background:
            radial-gradient(circle at top left, rgba(230, 0, 18, .08), transparent 38%),
            linear-gradient(180deg, #ffffff 0%, #f7fafc 100%);
    }
    .detail-page-shell .modal-body {
        overflow: visible !important;
        max-height: none !important;
        height: auto !important;
    }
    .detail-page-shell .detail-modal-top {
        display: grid;
        grid-template-columns: minmax(420px, 52%) 1fr;
        min-height: 320px;
        border-bottom: 1px solid #e9eef5;
        background: transparent;
    }
    .detail-page-shell .detail-modal-banner {
        background: #0f172a;
        min-height: 320px;
        overflow: hidden;
        padding: 0;
    }
    .detail-page-shell .detail-modal-banner-media {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        opacity: .94;
    }
    .detail-page-shell .detail-modal-summary { padding: 0 !important; }
    .detail-page-shell .detail-modal-summary .w-100 { padding: 1rem 1.25rem !important; }
    .detail-page-shell .detail-modal-summary-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(160px, 220px); gap: 1rem; }
    .detail-page-shell .detail-modal-fact-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-top: 1rem; }
    .detail-page-shell .detail-modal-content-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
    .detail-page-shell .detail-modal-gallery-wrap { position: relative; }
    .detail-page-shell .detail-modal-gallery {
        display: flex;
        gap: 1rem !important;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        padding: .2rem 2.6rem .4rem;
    }
    .detail-page-shell .detail-modal-gallery img {
        width: 240px;
        height: 136px;
        object-fit: cover;
        border-radius: 14px;
        border: 2px solid rgba(15, 23, 42, .12);
        scroll-snap-align: start;
        flex: 0 0 auto;
        background: #0f172a;
    }
    .detail-page-shell .detail-gallery-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 3;
        width: 2.2rem;
        height: 2.2rem;
        border-radius: 999px;
        border: 1px solid rgba(13, 110, 253, .25);
        background: #fff;
        color: #0d6efd;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 6px 20px rgba(2, 6, 23, .12);
    }
    .detail-page-shell .detail-gallery-nav.prev { left: .15rem; }
    .detail-page-shell .detail-gallery-nav.next { right: .15rem; }

    @media (max-width: 768px) {
        .detail-page-shell {
            padding: 0 !important;
            padding-bottom: max(1rem, var(--nps-mobile-bottom-nav-space, calc(82px + env(safe-area-inset-bottom)))) !important;
        }
        .detail-page-shell .modal-content,
        .detail-page-shell .detail-modal-shell { border-radius: 0; }
        .detail-page-shell .detail-modal-shell {
            max-height: none;
            padding-top: max(0px, env(safe-area-inset-top));
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom)) !important;
            overflow: visible !important;
        }
        .detail-page-shell .modal-body { overflow: visible !important; }
        .detail-page-shell .detail-modal-top { grid-template-columns: 1fr; min-height: unset; }
        .detail-page-shell .detail-modal-banner { min-height: 200px; max-height: 240px; }
        .detail-page-shell .detail-modal-summary .w-100 { padding: 1rem !important; }
        .detail-page-shell .detail-modal-summary-grid { grid-template-columns: 1fr; }
        .detail-page-shell .detail-modal-console-card { display: flex; align-items: center; gap: .85rem; text-align: left; }
        .detail-page-shell .detail-modal-console-art { width: 88px; height: 72px; margin: 0; }
        .detail-page-shell .detail-modal-fact-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .55rem; }
        .detail-page-shell .detail-modal-content-grid { grid-template-columns: 1fr; }
        .detail-page-shell .detail-modal-section .card-body { padding: 1rem !important; }
        .detail-page-shell .detail-modal-gallery { gap: .7rem !important; padding-left: 2.2rem; padding-right: 2.2rem; }
        .detail-page-shell .detail-modal-gallery img { width: 78vw; max-width: 300px; height: auto; aspect-ratio: 16/9; }
        .detail-page-shell .detail-gallery-nav { display: none !important; }
    }
</style>

<div class="container-fluid py-3 detail-page-shell community-modal">
    @include('partials.modals.share_detail')
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const shell = document.querySelector('.detail-page-shell');
    if (!shell) return;
    const gallery = shell.querySelector('.detail-modal-gallery');
    if (!gallery || gallery.children.length < 2) return;
    if (gallery.closest('.detail-modal-gallery-wrap')) return;
    const isMobile = window.matchMedia('(max-width: 768px)').matches;

    const wrap = document.createElement('div');
    wrap.className = 'detail-modal-gallery-wrap';
    gallery.parentNode.insertBefore(wrap, gallery);
    wrap.appendChild(gallery);

    if (isMobile) return;

    const prev = document.createElement('button');
    prev.type = 'button';
    prev.className = 'detail-gallery-nav prev';
    prev.setAttribute('aria-label', 'Imagem anterior');
    prev.innerHTML = '<i class="bi bi-chevron-left"></i>';

    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'detail-gallery-nav next';
    next.setAttribute('aria-label', 'Próxima imagem');
    next.innerHTML = '<i class="bi bi-chevron-right"></i>';

    const step = function () { return Math.max(220, Math.floor(gallery.clientWidth * 0.82)); };
    prev.addEventListener('click', function () { gallery.scrollBy({ left: -step(), behavior: 'smooth' }); });
    next.addEventListener('click', function () { gallery.scrollBy({ left: step(), behavior: 'smooth' }); });

    wrap.appendChild(prev);
    wrap.appendChild(next);
});
</script>
@endsection
