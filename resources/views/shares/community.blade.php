@extends('layouts.admin')

@section('page-title')
    {{ __('Biblioteca Comunitária') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('game.index') }}">{{ __('Jogos') }}</a></li>
    <li class="breadcrumb-item">{{ __('Comunidade') }}</li>
@endsection

@section('content')
    @include('shares.partials.library_catalog', [
        'pageRoute' => 'shares.community',
        'detailRoute' => 'shares.community.show',
        'pageTitle' => __('Biblioteca Comunitária'),
        'pageSubtitle' => __('Explore jogos compartilhados por outros usuários e adicione-os à sua biblioteca com o mesmo fluxo da biblioteca principal.'),
        'pageIcon' => 'fas fa-globe-americas',
        'heroBadgeIcon' => 'bi bi-collection-fill',
        'accentButtonClass' => 'btn-primary',
        'accentLockClass' => 'btn-secondary',
        'switchRoute' => route('shares.premium'),
        'switchLabel' => __('Biblioteca Premium'),
        'showPremiumWarning' => false,
        'isPremiumDonor' => $isPremiumDonor ?? false,
        'canUseSysmoduleQueue' => $canUseSysmoduleQueue ?? false,
    ])
@endsection
