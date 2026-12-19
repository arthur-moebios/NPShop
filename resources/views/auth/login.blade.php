@extends('layouts.saves-auth')
@section('content')
    @php
        $loginProviders = collect([
            ['key' => 'google', 'label' => 'Google', 'icon' => 'fab fa-google', 'style' => 'outline-danger', 'ready' => \App\Support\OAuthProviderConfig::isReady('google')],
            ['key' => 'microsoft', 'label' => 'Microsoft', 'icon' => 'fab fa-microsoft', 'style' => 'outline-primary', 'ready' => \App\Support\OAuthProviderConfig::isReady('microsoft')],
            ['key' => 'github', 'label' => 'GitHub', 'icon' => 'fab fa-github', 'style' => 'outline-dark', 'ready' => \App\Support\OAuthProviderConfig::isReady('github')],
            ['key' => 'twitch', 'label' => 'Twitch', 'icon' => 'fab fa-twitch', 'style' => 'outline-secondary', 'ready' => \App\Support\OAuthProviderConfig::isReady('twitch')],
            ['key' => 'discord', 'label' => 'Discord', 'icon' => 'fab fa-discord', 'style' => 'outline-primary', 'ready' => \App\Support\OAuthProviderConfig::isReady('discord')],
        ])->filter(fn ($provider) => (bool) $provider['ready'])->values();
    @endphp
    <section class="card border-0 shadow-sm">
        <div class="card-body p-4 p-md-5">
            <h1 class="h3 mb-2">{{ __('Entrar nos seus saves') }}</h1>
            <p class="text-muted mb-4">{{ __('Use sua conta NPShop para continuar.') }}</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif

            @if($loginProviders->isNotEmpty())
                <div class="d-grid gap-2 mb-4">
                    @foreach($loginProviders as $provider)
                        <a class="btn btn-{{ $provider['style'] }}" href="{{ route('social.redirect', $provider['key']) }}">
                            <i class="{{ $provider['icon'] }} me-2" aria-hidden="true"></i>
                            {{ __('Continuar com :provider', ['provider' => $provider['label']]) }}
                        </a>
                    @endforeach
                </div>
                <div class="position-relative text-center my-4">
                    <hr class="border-secondary opacity-25">
                    <span class="position-absolute top-50 start-50 translate-middle bg-white px-2 text-muted small">{{ __('ou use email e senha') }}</span>
                </div>
            @else
                <div class="alert alert-light border small" role="status">
                    O login por provedor estará disponível após configurar credenciais OAuth válidas.
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="vstack gap-3">
                @csrf
                <div>
                    <label class="form-label" for="email">{{ __('Email') }}</label>
                    <input class="form-control @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="password">{{ __('Senha') }}</label>
                    <input class="form-control @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="current-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-check-label"><input class="form-check-input me-1" type="checkbox" name="remember" value="1"> {{ __('Lembrar de mim') }}</label>
                    <a href="{{ route('password.request') }}">{{ __('Esqueceu a senha?') }}</a>
                </div>
                <button class="btn btn-primary btn-lg mt-2" type="submit">{{ __('Entrar') }}</button>
            </form>

            <p class="text-muted text-center mt-4 mb-0">{{ __('Novo por aqui?') }} <a href="{{ route('register') }}">{{ __('Criar uma conta') }}</a></p>
        </div>
    </section>
@endsection
