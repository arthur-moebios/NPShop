@extends('layouts.saves')

@section('title', 'Armazenamento de saves')

@push('styles')
<style>
    .storage-page { max-width:920px; margin:0 auto; }
    .storage-page h1 { font-size:1.45rem; font-weight:700; }
    .storage-page .card { border:1px solid #e5e9f0; border-radius:12px; box-shadow:0 2px 8px rgba(16,24,40,.035)!important; }
    .storage-provider { display:flex; align-items:center; gap:.8rem; }
    .storage-provider-mark { display:grid; place-items:center; flex:0 0 42px; width:42px; height:42px; border-radius:10px; background:#edf3ff; color:#1746a2; font-weight:800; }
    .storage-status { display:inline-flex; align-items:center; gap:.4rem; border-radius:999px; padding:.23rem .55rem; background:#f2f4f7; color:#475467; font-size:.75rem; font-weight:650; }
    .storage-status.connected { background:#ecfdf3; color:#067647; }
    .storage-status::before { content:""; width:.42rem; height:.42rem; border-radius:50%; background:currentColor; }
    .storage-hint { border-left:3px solid #d0d5dd; padding-left:.75rem; }
    body[data-theme="dark"] .storage-page .card { background:#19212c; border-color:#303b4b; color:#e5eaf2; }
    body[data-theme="dark"] .storage-provider-mark { background:#263952; color:#cfe0ff; }
    @media(max-width:575px) { .storage-page .card-body { padding:1rem; } }
</style>
@endpush

@section('content')
<div class="storage-page row g-3">
    <div class="col-12">
        <h1 class="mb-1">Armazenamento</h1>
        <p class="text-muted mb-0">Vincule uma conta para sincronizar e recuperar seus saves.</p>
    </div>

    @if(session('success'))
        <div class="col-12"><div class="alert alert-success" role="status">{{ session('success') }}</div></div>
    @endif
    @if(session('error'))
        <div class="col-12"><div class="alert alert-danger" role="alert">{{ session('error') }}</div></div>
    @endif
    @if($errors->any())
        <div class="col-12"><div class="alert alert-danger" role="alert">{{ $errors->first() }}</div></div>
    @endif

    <div class="col-md-6">
        <section class="card h-100 shadow-sm">
            <div class="card-body d-flex flex-column gap-3">
                <div class="storage-provider">
                    <span class="storage-provider-mark" aria-hidden="true">@include('partials.saves.provider-icon', ['provider' => 'google', 'size' => 32])</span>
                    <div>
                        <h2 class="h5 mb-1">Google Drive</h2>
                        <span class="storage-status {{ $googleConnected ? 'connected' : '' }}">{{ $googleConnected ? 'Conectado' : 'Não conectado' }}</span>
                    </div>
                </div>
                <p class="text-muted mb-0">{{ $googleConnected ? 'Os backups guardados nesta conta continuam disponíveis para restauração.' : 'Conecte sua conta Google para guardar os próximos backups e restaurar os que estão no Drive.' }}</p>
                <div class="mt-auto d-flex gap-2 flex-wrap">
                    @if($googleConnected)
                        <form method="POST" action="{{ route('google.revoke') }}" onsubmit="return confirm('Desconectar o Google Drive? Os backups existentes não serão apagados.');">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm" type="submit">Desconectar</button>
                        </form>
                    @elseif($googleOAuthReady)
                        <a class="btn btn-primary" href="{{ route('google.login') }}">Vincular Google Drive</a>
                    @else
                        <button class="btn btn-primary" type="button" disabled>OAuth não configurado</button>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <div class="col-md-6">
        <section class="card h-100 shadow-sm">
            <div class="card-body d-flex flex-column gap-3">
                <div class="storage-provider">
                    <span class="storage-provider-mark" aria-hidden="true">@include('partials.saves.provider-icon', ['provider' => 'onedrive', 'size' => 32])</span>
                    <div>
                        <h2 class="h5 mb-1">Microsoft OneDrive</h2>
                        <span class="storage-status {{ $oneDriveConnected ? 'connected' : '' }}">{{ $oneDriveConnected ? 'Conectado' : 'Não conectado' }}</span>
                    </div>
                </div>
                <p class="text-muted mb-0">{{ $oneDriveConnected ? 'Os backups guardados nesta conta continuam disponíveis para restauração.' : 'Conecte sua conta Microsoft para usar o OneDrive como destino de novos backups.' }}</p>
                <div class="mt-auto d-flex gap-2 flex-wrap">
                    @if($oneDriveConnected)
                        <form method="POST" action="{{ route('onedrive.disconnect') }}" onsubmit="return confirm('Desconectar o OneDrive? Os backups existentes não serão apagados.');">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm" type="submit">Desconectar</button>
                        </form>
                    @elseif($oneDriveOAuthReady)
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('onedrive.login') }}">Vincular OneDrive</a>
                    @else
                        <button class="btn btn-primary" type="button" disabled>OAuth não configurado</button>
                    @endif
                </div>
            </div>
        </section>
    </div>

    <div class="col-12">
        <section class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Destino padrão</h2>
                <p class="text-muted">Define onde os próximos saves serão guardados. Cada backup antigo continua no provider em que foi enviado.</p>
                <form method="POST" action="{{ route('settings.save-storage.update') }}" class="d-flex align-items-center gap-3 flex-wrap">
                    @csrf
                    <select class="form-select" name="save_storage_provider" aria-label="Destino padrão" style="max-width: 18rem">
                        <option value="google" @selected($saveProvider === 'google')>Google Drive</option>
                        <option value="onedrive" @selected($saveProvider === 'onedrive')>OneDrive</option>
                    </select>
                    <button class="btn btn-dark" type="submit">Salvar preferência</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
