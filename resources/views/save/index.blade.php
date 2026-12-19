@extends('layouts.saves')

@section('title', 'Meus saves')

@push('styles')
<style>
    .save-page { max-width: 1240px; margin: 0 auto; color: #172033; }
    .save-page-header { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; padding:.9rem 1rem; background:#fff; border:1px solid #cfd8e4; border-radius:12px; box-shadow:0 4px 12px rgba(16,24,40,.07); }
    .save-page-header h1 { display:flex; align-items:center; gap:.5rem; font-size:1.55rem; font-weight:700; margin:0 0 .25rem; }
    .save-page-header h1 img { width:27px; height:27px; object-fit:contain; border-radius:5px; }
    .save-page-header p { color:#667085; margin:0; }
    .save-actions { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
    .save-actions .form-control { min-width:210px; }
    .save-search-form { display:flex; align-items:center; gap:.4rem; }
    .save-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.75rem; margin:1rem 0; }
    .save-cloud-link { display:flex; align-items:center; gap:.8rem; padding:.8rem .95rem; background:#fff; border:1px solid #cfd8e4; border-radius:10px; box-shadow:0 3px 9px rgba(16,24,40,.06); }
    .save-cloud-mark { display:grid; place-items:center; flex:0 0 38px; width:38px; height:38px; border-radius:9px; background:#edf3ff; color:#1746a2; font-weight:750; }
    .save-cloud-copy { flex:1; min-width:0; }
    .save-cloud-copy strong { display:block; font-size:.92rem; }
    .save-cloud-copy span { display:block; color:#667085; font-size:.8rem; }
    .save-dashboard-section { margin-top:1rem; padding:1rem; background:#fff; border:1px solid #c6d0dd; border-radius:12px; box-shadow:0 4px 12px rgba(16,24,40,.075); }
    .save-section-heading { display:flex; justify-content:space-between; align-items:center; gap:.75rem; margin:-.1rem 0 .75rem; padding:0 0 .6rem; border-bottom:1px solid #dbe2eb; }
    .save-section-heading h2 { margin:0; font-size:1.05rem; font-weight:700; }
    .save-section-heading a { font-size:.82rem; text-decoration:none; }
    .save-progress-panel { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; padding:.85rem 1rem; border:1px solid #cfd8e4; border-radius:10px; background:#f8fafc; }
    .save-progress-stat { min-width:130px; padding-right:1rem; border-right:1px solid #e5e9f0; }
    .save-progress-stat:last-of-type { border-right:0; }
    .save-progress-stat span { display:block; color:#667085; font-size:.75rem; }
    .save-progress-stat strong { font-size:1.1rem; }
    .save-progress-recent { display:flex; flex:1; min-width:220px; flex-wrap:wrap; gap:.4rem; }
    .save-progress-chip { display:flex; align-items:center; gap:.4rem; max-width:230px; padding:.35rem .55rem; border:1px solid #e5e9f0; border-radius:7px; color:#344054; text-decoration:none; font-size:.76rem; }
    .save-progress-chip span:first-child { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .saves-console-list { display:grid; gap:.65rem; }
    .saves-console-card { display:flex; align-items:center; gap:.85rem; padding:.75rem; border:1px solid #d3dce7; border-radius:10px; background:#fff; box-shadow:0 2px 6px rgba(16,24,40,.045); }
    .saves-console-art { flex:0 0 112px; width:112px; height:64px; display:grid; place-items:center; }
    .saves-console-art img { max-width:112px; max-height:64px; object-fit:contain; }
    .saves-console-copy { flex:1; min-width:0; display:grid; gap:.17rem; font-size:.82rem; }
    .saves-console-copy strong { font-size:.93rem; }
    .saves-console-copy>span { color:#667085; }
    .saves-console-status { border-radius:999px; padding:.15rem .45rem; background:#f2f4f7; color:#475467; font-size:.7rem; }
    .saves-console-status.is-linked { background:#ecfdf3; color:#067647; }
    .saves-color-dot { display:inline-block; width:11px; height:11px; margin:0 .12rem; vertical-align:-1px; border-radius:50%; background:var(--joy-color); border:1px solid rgba(0,0,0,.15); }
    .save-summary-item { background:#fff; border:1px solid #cfd8e4; border-radius:10px; padding:.8rem 1rem; box-shadow:0 2px 6px rgba(16,24,40,.045); }
    .save-summary-label { display:block; color:#667085; font-size:.78rem; margin-bottom:.2rem; }
    .save-summary-value { font-size:1.05rem; font-weight:700; }
    .save-tools { display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin:1rem 0 .6rem; }
    .save-filters { display:flex; gap:.4rem; flex-wrap:wrap; }
    .save-filter { border:1px solid #d8dee8; background:#fff; color:#475467; border-radius:999px; padding:.36rem .75rem; font-size:.85rem; }
    .save-filter[aria-pressed="true"] { border-color:#2558c7; background:#edf3ff; color:#1746a2; font-weight:600; }
    .save-table-wrap { overflow:auto; background:#fff; border:1px solid #cbd5e1; border-radius:10px; box-shadow:0 2px 8px rgba(16,24,40,.05); }
    .save-table { width:100%; min-width:760px; border-collapse:collapse; }
    .save-table th { padding:.7rem .85rem; text-align:left; color:#667085; background:#f8fafc; font-size:.75rem; font-weight:600; white-space:nowrap; border-bottom:1px solid #e5e9f0; }
    .save-table td { padding:.78rem .85rem; border-bottom:1px solid #edf0f4; vertical-align:middle; }
    .save-table tr:last-child td { border-bottom:0; }
    .save-game-name { display:block; font-weight:650; color:#172033; text-decoration:none; }
    .save-game-name:hover { color:#1746a2; }
    .save-game-cell { display:flex; align-items:center; gap:.7rem; min-width:0; }
    .save-game-icon { flex:0 0 40px; width:40px; height:40px; border-radius:7px; object-fit:cover; background:#eef1f5; }
    .save-game-icon-fallback { display:flex; align-items:center; justify-content:center; color:#667085; font-size:.72rem; font-weight:700; }
    .save-game-identity { min-width:0; }
    .save-game-id,.save-muted { display:block; font-size:.78rem; color:#667085; }
    .save-status { display:inline-flex; align-items:center; gap:.35rem; border-radius:999px; padding:.23rem .55rem; font-size:.76rem; font-weight:600; white-space:nowrap; }
    .save-status::before { content:""; width:.42rem; height:.42rem; border-radius:50%; background:currentColor; }
    .save-status-ok { background:#ecfdf3; color:#067647; }
    .save-status-partial { background:#fffaeb; color:#b54708; }
    .save-status-local { background:#f2f4f7; color:#475467; }
    .save-empty { background:#fff; border:1px solid #e5e9f0; border-radius:10px; padding:2.5rem 1rem; text-align:center; color:#667085; }
    .save-empty strong { display:block; color:#172033; font-size:1.1rem; margin-bottom:.35rem; }
    .save-upload { background:#fff; border:1px solid #e5e9f0; border-radius:10px; padding:.9rem 1rem; margin:1rem 0; }
    .save-upload form { display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; }
    .save-upload input[type=file] { max-width:100%; }
    .save-verification { margin-top:1rem; background:#fff; border:1px solid #e5e9f0; border-radius:10px; }
    .save-verification summary { cursor:pointer; padding:.8rem 1rem; font-weight:600; }
    .save-verification-list { padding:0 1rem 1rem; }
    .save-verification-row { display:flex; justify-content:space-between; gap:1rem; padding:.6rem 0; border-top:1px solid #edf0f4; font-size:.85rem; }
    body[data-theme="dark"] .save-page { color:#e5eaf2; }
    body[data-theme="dark"] .save-page-header p, body[data-theme="dark"] .save-summary-label,
    body[data-theme="dark"] .save-game-id, body[data-theme="dark"] .save-muted { color:#aab5c5; }
    body[data-theme="dark"] .save-page-header, body[data-theme="dark"] .save-summary-item, body[data-theme="dark"] .save-table-wrap,
    body[data-theme="dark"] .save-upload, body[data-theme="dark"] .save-verification, body[data-theme="dark"] .save-cloud-link,
    body[data-theme="dark"] .save-empty, body[data-theme="dark"] .save-filter, body[data-theme="dark"] .save-progress-panel,
    body[data-theme="dark"] .save-dashboard-section { background:#19212c; border-color:#303b4b; color:#e5eaf2; }
    body[data-theme="dark"] .save-table th { background:#202a37; border-color:#303b4b; color:#aab5c5; }
    body[data-theme="dark"] .save-cloud-copy span { color:#aab5c5; }
    body[data-theme="dark"] .save-progress-stat { border-color:#303b4b; }
    body[data-theme="dark"] .save-progress-stat span { color:#aab5c5; }
    body[data-theme="dark"] .save-progress-chip { color:#d8e0eb; border-color:#303b4b; }
    body[data-theme="dark"] .saves-console-card { background:#19212c; border-color:#303b4b; }
    body[data-theme="dark"] .saves-console-copy>span { color:#aab5c5; }
    body[data-theme="dark"] .save-table td, body[data-theme="dark"] .save-verification-row { border-color:#303b4b; }
    body[data-theme="dark"] .save-game-name, body[data-theme="dark"] .save-empty strong { color:#f3f5f8; }
    body[data-theme="dark"] .save-game-icon { background:#303b4b; }
    @media (max-width:760px) {
        .save-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .save-page-header h1 { font-size:1.35rem; }
        .save-page-header { padding:.75rem; border-radius:11px; }
        .save-actions { width:100%; }
        .save-search-form { width:100%; }
        .save-actions .form-control { flex:1; min-width:0; }
        .save-cloud-link { align-items:flex-start; }
        .save-dashboard-section { margin-top:.85rem; padding:.8rem; border-radius:12px; box-shadow:0 3px 10px rgba(16,24,40,.07); }
        .save-summary { gap:.5rem; margin:.75rem 0; }
        .save-summary-item { padding:.65rem .7rem; border-radius:9px; }
        .save-upload { padding:.8rem; }
        .save-upload form { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.55rem; }
        .save-upload form strong, .save-upload form .save-muted { grid-column:1 / -1; }
        .save-upload input[type=file] { width:100%; min-width:0; grid-column:1 / -1; }
        .save-filters { width:100%; overflow-x:auto; flex-wrap:nowrap; padding-bottom:.2rem; }
        .save-filter { flex:0 0 auto; }
        .saves-console-card { gap:.55rem; padding:.6rem; }
        .saves-console-art { flex-basis:76px; width:76px; height:56px; }
        .saves-console-art img { max-width:76px; max-height:56px; }
        .saves-console-card form .btn { font-size:.7rem; padding:.25rem .4rem; }
        .save-verification-row { flex-direction:column; gap:.2rem; }
        .save-table { min-width:0; display:block; }
        .save-table thead { display:none; }
        .save-table tbody { display:block; }
        .save-table tr.save-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.45rem .75rem; margin:0 .45rem .55rem; padding:.8rem; border:1px solid #dbe2eb; border-radius:11px; background:#fff; box-shadow:0 2px 5px rgba(16,24,40,.045); }
        .save-table tr.save-row td { display:block; min-width:0; border:0; padding:0; }
        .save-table tr.save-row td:nth-child(1) { grid-column:1; grid-row:1; }
        .save-table tr.save-row td:nth-child(2) { grid-column:1; grid-row:2; }
        .save-table tr.save-row td:nth-child(3) { grid-column:1; grid-row:3; }
        .save-table tr.save-row td:nth-child(4) { grid-column:2; grid-row:2 / span 2; align-self:center; text-align:right; }
        .save-table tr.save-row td:nth-child(5) { display:none; }
        .save-table tr.save-row td:nth-child(6) { grid-column:2; grid-row:1; }
        .save-table tr[hidden], .save-table #save-no-results[hidden] { display:none !important; }
        body[data-theme="dark"] .save-table tr.save-row { border-color:#303b4b; background:#151c25; }
    }
</style>
@endpush

@section('content')
@php
    $titleCount = (int)($overview['titles_count'] ?? 0);
    $fileCount = (int)($overview['files_count'] ?? 0);
    $cloudFileCount = (int)($overview['cloud_files_count'] ?? 0);
    $totalBytes = (int)($overview['total_size_bytes'] ?? 0);
@endphp

<div class="save-page">
    <div class="save-page-header">
        <div>
            <h1><img src="{{ asset('assets/logo.png') }}" alt="NPShop">NPShop Saves</h1>
            <p>Armazenamento, consoles, progresso e backups em um só lugar.</p>
        </div>
        <div class="save-actions">
            <form class="save-search-form" method="GET" action="{{ route('save.index') }}">
                <input id="save-search" name="q" value="{{ $search ?? '' }}" class="form-control form-control-sm" type="search" placeholder="Buscar jogo ou Title ID" aria-label="Buscar jogo ou Title ID">
                <button class="btn btn-primary btn-sm" type="submit">Buscar</button>
                @if(!empty($search))<a class="btn btn-outline-secondary btn-sm" href="{{ route('save.index') }}">Limpar</a>@endif
            </form>
        </div>
    </div>

    @if(session('ok'))<div class="alert alert-success py-2" role="status">{{ session('ok') }}</div>@endif
    @if(session('success'))<div class="alert alert-success py-2" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger py-2" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>@endif

    @php
        $usingGoogle = ($saveProvider ?? 'google') === 'google';
        $providerLabel = $usingGoogle ? 'Google Drive' : 'OneDrive';
        $providerConnected = $usingGoogle ? ($googleConnected ?? false) : ($oneDriveConnected ?? false);
        $providerReady = $usingGoogle ? ($googleOAuthReady ?? false) : ($oneDriveOAuthReady ?? false);
        $connectRoute = $usingGoogle ? 'google.login' : 'onedrive.login';
    @endphp
    <section class="save-cloud-link" aria-label="Conexão de armazenamento">
        <span class="save-cloud-mark" aria-hidden="true">@include('partials.saves.provider-icon', ['provider' => $usingGoogle ? 'google' : 'onedrive', 'size' => 26])</span>
        <div class="save-cloud-copy">
            <strong>{{ $providerLabel }} · {{ $providerConnected ? 'conectado' : 'precisa conectar' }}</strong>
            <span>{{ $providerConnected ? 'Este é o destino dos novos backups. Os backups existentes mantêm o provider original.' : 'Vincule sua conta para enviar novos saves e manter os backups recuperáveis.' }}</span>
        </div>
        @if($providerConnected)
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('settings.index') }}">Gerenciar</a>
        @elseif($providerReady)
            <a class="btn btn-primary btn-sm" href="{{ route($connectRoute) }}">Vincular conta</a>
        @else
            <a class="btn btn-outline-primary btn-sm" href="{{ route('settings.index') }}">Configurar</a>
        @endif
    </section>

    <section class="save-dashboard-section" aria-labelledby="consoles-heading">
        <div class="save-section-heading">
            <h2 id="consoles-heading">Consoles</h2>
            <a href="{{ route('devices.index') }}">{{ $consoles->isNotEmpty() ? 'Gerenciar' : 'Vincular console' }}</a>
        </div>
        @if($consoles->isNotEmpty())
            <div class="saves-console-list">
                @foreach($consoles as $console)
                    @include('partials.saves.console-card', ['console' => $console, 'consoleStatesByDevice' => $consoleStatesByDevice ?? []])
                @endforeach
            </div>
        @else
            <div class="save-empty py-3">Nenhum console vinculado. <a href="{{ route('device.form') }}">Vincule seu Nintendo Switch</a> para enviar saves automaticamente.</div>
        @endif
    </section>

    <section class="save-dashboard-section" aria-labelledby="progress-heading">
        <div class="save-section-heading">
            <h2 id="progress-heading">Progresso</h2>
            <a href="{{ route('save.profile') }}">Ver painel completo</a>
        </div>
        <div class="save-progress-panel">
            <div class="save-progress-stat"><span>Jogos acompanhados</span><strong>{{ number_format((int)($progressOverview['tracked_titles_count'] ?? 0), 0, ',', '.') }}</strong></div>
            <div class="save-progress-stat"><span>Versões com progresso</span><strong>{{ number_format((int)($progressOverview['tracked_files_count'] ?? 0), 0, ',', '.') }}</strong></div>
            <div class="save-progress-recent">
                @forelse($progressItems ?? [] as $progressItem)
                    <a class="save-progress-chip" href="{{ route('save.show', $progressItem->title_id) }}">
                        <span>{{ $progressItem->game_name }}</span>
                        <strong>{{ number_format((float)$progressItem->progress_avg_percent, 0, ',', '.') }}%</strong>
                    </a>
                @empty
                    <span class="save-muted">Seus jogos com progresso aparecerão aqui.</span>
                @endforelse
            </div>
        </div>
    </section>

    <section class="save-dashboard-section" aria-labelledby="saves-heading">
        <div class="save-section-heading">
            <h2 id="saves-heading">Saves</h2>
            <span class="save-muted">{{ number_format($titleCount, 0, ',', '.') }} jogos · {{ number_format($fileCount, 0, ',', '.') }} backups</span>
        </div>

    <div class="save-summary" aria-label="Resumo dos backups">
        <div class="save-summary-item"><span class="save-summary-label">Jogos</span><span class="save-summary-value">{{ number_format($titleCount, 0, ',', '.') }}</span></div>
        <div class="save-summary-item"><span class="save-summary-label">Backups</span><span class="save-summary-value">{{ number_format($fileCount, 0, ',', '.') }}</span></div>
        <div class="save-summary-item"><span class="save-summary-label">Com ID de nuvem</span><span class="save-summary-value">{{ number_format($cloudFileCount, 0, ',', '.') }}</span></div>
        <div class="save-summary-item"><span class="save-summary-label">Espaço usado</span><span class="save-summary-value">{{ \App\Models\Utility::human_bytes($totalBytes) }}</span></div>
    </div>

    @if(($unlinkedSaveCount ?? 0) > 0)
        <div class="alert alert-warning d-flex justify-content-between align-items-center gap-3 flex-wrap py-2" role="status">
            <span><strong>{{ number_format((int)$unlinkedSaveCount, 0, ',', '.') }} backups precisam de conferência.</strong> A verificação tenta localizar os arquivos na nuvem e não apaga saves.</span>
            <form method="POST" action="{{ route('save.verify-cloud.all') }}">
                @csrf
                <input type="hidden" name="per_page" value="150">
                <button class="btn btn-sm btn-warning" type="submit">Verificar backups</button>
            </form>
        </div>
    @endif

    <section class="save-upload" aria-labelledby="upload-save-heading">
        <form method="POST" action="{{ route('save.upload.smart.web') }}" enctype="multipart/form-data">
            @csrf
            <strong id="upload-save-heading">Adicionar backup</strong>
            <input class="form-control form-control-sm" type="file" name="file" accept=".zip,application/zip" required aria-label="Arquivo ZIP do save">
            <button class="btn btn-primary btn-sm" type="submit">Enviar ZIP</button>
            <span class="save-muted">ZIP de JKSV, Checkpoint ou EdiZon (até 500 MB)</span>
        </form>
    </section>

    <div class="save-tools">
        <div class="save-filters" role="group" aria-label="Filtrar jogos">
            <button class="save-filter" type="button" data-save-filter="all" aria-pressed="true">Todos</button>
            <button class="save-filter" type="button" data-save-filter="attention" aria-pressed="false">Sem ID de nuvem</button>
            <button class="save-filter" type="button" data-save-filter="cloud" aria-pressed="false">Com ID de nuvem</button>
            <button class="save-filter" type="button" data-save-filter="progress" aria-pressed="false">Com progresso</button>
        </div>
        <span class="save-muted"><span id="save-visible-count">{{ number_format($items->count(), 0, ',', '.') }}</span> jogos nesta página</span>
    </div>

    @if($items->count() === 0)
        <div class="save-empty">
            <strong>{{ !empty($search) ? 'Nenhum jogo encontrado' : 'Nenhum backup ainda' }}</strong>
            @if(!empty($search))
                Tente outro nome ou Title ID.
            @else
                Envie um ZIP acima ou vincule seu console para começar a guardar saves.
            @endif
        </div>
    @else
        <div class="save-table-wrap">
            <table class="save-table">
                <thead>
                    <tr>
                        <th>Jogo</th>
                        <th>Último backup</th>
                        <th>Backups</th>
                        <th>Armazenamento</th>
                        <th>Progresso</th>
                        <th><span class="visually-hidden">Ações</span></th>
                    </tr>
                </thead>
                <tbody id="save-list">
                    @foreach($items as $item)
                        @php
                            $titleId = strtoupper(trim((string)$item->title_id));
                            $titleFiles = (int)($item->files_count ?? 0);
                            $titleCloudFiles = (int)($item->cloud_files_count ?? 0);
                            $attention = $titleCloudFiles < $titleFiles;
                            $progressTracked = (int)($item->progress_tracked_count ?? 0) > 0;
                            $lastAt = $item->last_at ?? null;
                            $gameName = trim((string)($item->game_name ?? '')) ?: 'Jogo sem nome';
                        @endphp
                        <tr class="save-row"
                            data-search="{{ \Illuminate\Support\Str::lower($gameName.' '.$titleId) }}"
                            data-attention="{{ $attention ? '1' : '0' }}"
                            data-cloud="{{ $titleCloudFiles > 0 ? '1' : '0' }}"
                            data-progress="{{ $progressTracked ? '1' : '0' }}">
                            <td>
                                <div class="save-game-cell">
                                    @if(preg_match('/^[A-F0-9]{16}$/', $titleId))
                                        <img class="save-game-icon" src="https://api.nlib.cc/nx/{{ $titleId }}/icon/512/512/" alt="" width="40" height="40" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'save-game-icon save-game-icon-fallback',textContent:'{{ substr($titleId, 0, 2) }}'}))">
                                    @else
                                        <span class="save-game-icon save-game-icon-fallback" aria-hidden="true">{{ substr($titleId, 0, 2) ?: '—' }}</span>
                                    @endif
                                    <div class="save-game-identity">
                                        <a class="save-game-name" href="{{ route('save.show', $item->title_id) }}">{{ $gameName }}</a>
                                        <span class="save-game-id">{{ $titleId }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($lastAt)
                                    <span>{{ \Illuminate\Support\Carbon::parse($lastAt)->format('d/m/Y H:i') }}</span>
                                    <span class="save-muted">Última atividade</span>
                                @else
                                    <span class="save-muted">Sem data</span>
                                @endif
                            </td>
                            <td><strong>{{ number_format($titleFiles, 0, ',', '.') }}</strong><span class="save-muted">{{ \App\Models\Utility::human_bytes((int)($item->total_size ?? 0)) }}</span></td>
                            <td>
                                @if($titleCloudFiles >= $titleFiles && $titleFiles > 0)
                                <span class="save-status save-status-ok">Com ID de nuvem</span>
                                @elseif($titleCloudFiles > 0)
                                    <span class="save-status save-status-partial">Parcial</span>
                                    <span class="save-muted">{{ $titleCloudFiles }}/{{ $titleFiles }} arquivos</span>
                                @else
                                    <span class="save-status save-status-local">Conferir</span>
                                    <span class="save-muted">{{ $titleFiles }} sem ID de nuvem</span>
                                @endif
                            </td>
                            <td>
                                @if($progressTracked)
                                    <span>{{ number_format((float)$item->progress_avg_percent, 0, ',', '.') }}%</span>
                                @else
                                    <span class="save-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('save.show', $item->title_id) }}">Abrir</a></td>
                        </tr>
                    @endforeach
                    <tr id="save-no-results" hidden><td colspan="6" class="text-center text-muted py-4">Nenhum jogo corresponde à busca.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
            <span class="save-muted">Mostrando {{ number_format($items->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($items->lastItem() ?? 0, 0, ',', '.') }} de {{ number_format($items->total(), 0, ',', '.') }} jogos</span>
            {{ $items->links('pagination::bootstrap-5') }}
        </div>
    @endif

    @if(($verificationItems ?? collect())->isNotEmpty())
        <details class="save-verification">
            <summary>Resultados recentes da verificação ({{ number_format($verificationItems->count(), 0, ',', '.') }})</summary>
            <div class="save-verification-list">
                @foreach($verificationItems as $verification)
                    <div class="save-verification-row">
                        <span>{{ $verification->message ?: ucfirst($verification->status) }}</span>
                        <span class="save-muted">{{ $verification->checked_at?->format('d/m/Y H:i') ?? 'Data indisponível' }}</span>
                    </div>
                @endforeach
                <form class="mt-3" method="POST" action="{{ route('save.verify-cloud.clear') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-secondary btn-sm" type="submit">Ocultar resultados</button>
                </form>
            </div>
        </details>
    @endif
    </section>
</div>
@endsection

@push('script-page')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const search = document.getElementById('save-search');
    const rows = Array.from(document.querySelectorAll('.save-row'));
    const filters = Array.from(document.querySelectorAll('[data-save-filter]'));
    const count = document.getElementById('save-visible-count');
    const empty = document.getElementById('save-no-results');
    let activeFilter = 'all';

    const update = () => {
        const query = (search?.value || '').trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const matchesText = (row.dataset.search || '').includes(query);
            const matchesFilter = activeFilter === 'all'
                || (activeFilter === 'attention' && row.dataset.attention === '1')
                || (activeFilter === 'cloud' && row.dataset.cloud === '1')
                || (activeFilter === 'progress' && row.dataset.progress === '1');
            row.hidden = !(matchesText && matchesFilter);
            if (!row.hidden) visible++;
        });
        if (count) count.textContent = visible.toLocaleString('pt-BR');
        if (empty) empty.hidden = visible > 0;
    };

    search?.addEventListener('input', update);
    filters.forEach((button) => button.addEventListener('click', () => {
        activeFilter = button.dataset.saveFilter || 'all';
        filters.forEach((item) => item.setAttribute('aria-pressed', item === button ? 'true' : 'false'));
        update();
    }));
});
</script>
@endpush
