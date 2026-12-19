@extends('layouts.admin')

@section('page-title')
    {{ __('Biblioteca Premium') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('game.index') }}">{{ __('Jogos') }}</a></li>
    <li class="breadcrumb-item">{{ __('Comunidade') }}</li>
@endsection

@section('content')
    @include('shares.partials.library_catalog', [
        'pageRoute' => 'shares.premium',
        'detailRoute' => 'shares.premium.show',
        'pageTitle' => __('Biblioteca Premium'),
        'pageSubtitle' => __('Explore jogos exclusivos da coleção Premium, com atalhos de oferta e afiliado no mesmo padrão da biblioteca principal.'),
        'pageIcon' => 'fas fa-crown',
        'heroBadgeIcon' => 'bi bi-stars',
        'accentButtonClass' => 'btn-warning',
        'accentLockClass' => 'btn-secondary',
        'switchRoute' => route('shares.community'),
        'switchLabel' => __('Biblioteca Comunitária'),
        'showPremiumWarning' => !$isPremiumDonor,
        'isPremiumDonor' => $isPremiumDonor,
        'premiumSupportSnapshot' => $premiumSupportSnapshot ?? null,
        'canUseSysmoduleQueue' => $canUseSysmoduleQueue ?? false,
        'enableLiveQueuePanel' => true,
    ])
@endsection
