@extends('layouts.saves')

@section('title', 'Minha conta | NPShop Saves')

@section('content')
<style>
    .account-page { max-width: 940px; margin: 0 auto; }
    .account-page .account-card { background: #fff; border: 1px solid #dfe5ee; border-radius: 14px; box-shadow: 0 3px 14px rgba(21,35,58,.045); }
    .account-page .account-card + .account-card { margin-top: 1rem; }
    .account-page .account-card-header { padding: 1rem 1.2rem; border-bottom: 1px solid #e8edf3; }
    .account-page .account-card-body { padding: 1.2rem; }
    .account-page .provider-row { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.75rem 0; border-bottom:1px solid #edf0f4; }
    .account-page .provider-row:last-child { border-bottom:0; }
    .account-page .danger-card { border-color:#f3c6c6; }
    body[data-theme="dark"] .account-page .account-card { background:#19212c; border-color:#303b4b; color:#e0e6ef; }
    body[data-theme="dark"] .account-page .account-card-header,
    body[data-theme="dark"] .account-page .provider-row { border-color:#303b4b; }
    @media(max-width:575px) { .account-page .account-card-body { padding:1rem; } }
</style>

<div class="account-page">
    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ $user->avatar_url ?: asset('storage/upload/profile/avatar.png') }}" alt="" width="48" height="48" class="rounded-circle border" style="object-fit:cover">
            <div>
                <h1 class="h4 mb-1">Minha conta</h1>
                <p class="text-muted mb-0 small">Perfil, integrações e controle dos seus dados.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit"><i data-feather="log-out" class="me-1"></i>Sair da conta</button></form>
    </div>

    @foreach (['success' => 'success', 'error' => 'danger'] as $key => $class)
        @if (session($key)) <div class="alert alert-{{ $class }}">{{ session($key) }}</div> @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="account-card mb-3">
        <div class="account-card-header"><h2 class="h6 mb-0">Dados do perfil</h2></div>
        <div class="account-card-body">
            <form method="POST" action="{{ route('profile.update') }}" class="row g-3">
                @csrf @method('PATCH')
                <div class="col-md-6"><label for="accountName" class="form-label">Nome</label><input id="accountName" name="name" class="form-control" maxlength="120" required value="{{ old('name', $user->name) }}"></div>
                <div class="col-md-6"><label for="accountEmail" class="form-label">E-mail</label><input id="accountEmail" name="email" type="email" class="form-control" required value="{{ old('email', $user->email) }}"></div>
                <div class="col-12"><button class="btn btn-primary" type="submit">Salvar perfil</button></div>
            </form>
        </div>
    </section>

    <section class="account-card mb-3">
        <div class="account-card-header d-flex justify-content-between align-items-center gap-2">
            <h2 class="h6 mb-0">Armazenamento conectado</h2>
            <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.index') }}#settings-cloud">Gerenciar</a>
        </div>
        <div class="account-card-body">
            <div class="provider-row"><span><i data-feather="hard-drive" class="me-2"></i>Google Drive</span><span class="badge {{ $user->hasGoogleDriveConnection() ? 'bg-success' : 'bg-secondary' }}">{{ $user->hasGoogleDriveConnection() ? 'Conectado' : 'Desconectado' }}</span></div>
            <div class="provider-row"><span><i data-feather="cloud" class="me-2"></i>OneDrive</span><span class="badge {{ $user->hasOneDriveConnection() ? 'bg-success' : 'bg-secondary' }}">{{ $user->hasOneDriveConnection() ? 'Conectado' : 'Desconectado' }}</span></div>
        </div>
    </section>

    <section class="account-card mb-3">
        <div class="account-card-header"><h2 class="h6 mb-0">Seus dados e privacidade</h2></div>
        <div class="account-card-body">
            <p class="text-muted">Os saves e dados de consoles ficam na sua conta NPShop. Remover as integrações apaga da NPShop os tokens e vínculos Google, Microsoft, GitHub, Twitch e Discord; os arquivos já guardados nos provedores externos não são apagados.</p>
            <form method="POST" action="{{ route('privacy.erase') }}" class="row g-2 align-items-end" onsubmit="return confirm('Remover os vínculos e tokens de serviços conectados à sua conta?')">
                @csrf
                <div class="col-sm-6"><label for="privacyPassword" class="form-label">Senha atual</label><input id="privacyPassword" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
                <div class="col-sm-auto"><button class="btn btn-outline-secondary" type="submit">Remover integrações</button></div>
            </form>
        </div>
    </section>

    <section class="account-card danger-card">
        <div class="account-card-header"><h2 class="h6 text-danger mb-0">Excluir conta</h2></div>
        <div class="account-card-body">
            <p>Exclui permanentemente seu perfil NPShop, consoles vinculados, saves armazenados pela NPShop e dados relacionados. Os arquivos nos provedores Google Drive ou OneDrive não são apagados automaticamente. Esta ação não pode ser desfeita.</p>
            <form method="POST" action="{{ route('account.delete') }}" class="row g-2 align-items-end" onsubmit="return confirm('Esta exclusão é permanente. Deseja continuar?')">
                @csrf @method('DELETE')
                <div class="col-sm-6"><label for="deletePassword" class="form-label">Confirme com sua senha</label><input id="deletePassword" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
                <div class="col-12"><div class="form-check"><input id="confirmDelete" name="confirm_account_deletion" value="1" type="checkbox" class="form-check-input" required><label for="confirmDelete" class="form-check-label">Entendo que meus dados na NPShop serão excluídos permanentemente.</label></div></div>
                <div class="col-12"><button class="btn btn-danger" type="submit">Excluir minha conta</button></div>
            </form>
        </div>
    </section>
</div>
@endsection
