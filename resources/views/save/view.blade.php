@extends('layouts.saves')
@section('title', __('Análise de Save'))

@section('content')
    @php
        $gameTitle = $game->name ?? $game->title ?? $titleId;
        $providerLabels = [
            'google' => 'Google Drive',
            'onedrive' => 'OneDrive',
            'local' => __('Local'),
            'cloud' => __('Nuvem'),
        ];
        $formatLabels = [
            'npshop_switch' => 'NPShop Switch',
            'edizon' => 'EdiZon',
            'jksv' => 'JKSV',
            'checkpoint' => 'Checkpoint',
            'raw' => __('Raw'),
            'unknown' => __('Desconhecido'),
        ];
        $classLabels = [
            'primary' => __('Principal'),
            'latest_trusted' => __('Mais confiável'),
            'backup' => __('Backup'),
            'experimental' => __('Teste'),
        ];
        $slotNameMap = [];
        $slotDisplayName = function (?string $rawSlot) use (&$slotNameMap) {
            $rawSlot = trim((string) $rawSlot);
            if ($rawSlot === '' || $rawSlot === 'unknown') {
                return __('Slot desconhecido');
            }
            if (preg_match('/^[A-F0-9]{16,32}$/i', $rawSlot)) {
                if (!isset($slotNameMap[$rawSlot])) {
                    $slotNameMap[$rawSlot] = __('Perfil :n', ['n' => count($slotNameMap) + 1]);
                }
                return $slotNameMap[$rawSlot];
            }
            return $rawSlot;
        };
        $toArray = function ($value): array {
            if (is_array($value)) {
                return $value;
            }
            if ($value instanceof \stdClass) {
                return (array)$value;
            }
            return [];
        };
    @endphp

    <style>
        .save-detail-app { max-width: 880px; margin: 0 auto; }
        .save-view-hero { border:1px solid #e5eaf1; border-radius:18px; background:#fff; padding:1rem; box-shadow:0 5px 20px rgba(16,24,40,.045); }
        .save-view-head { display:flex; align-items:center; gap:.75rem; min-width:0; }
        .save-view-icon { width:52px; height:52px; flex:0 0 52px; border-radius:12px; object-fit:cover; background:#eef1f5; box-shadow:0 1px 4px rgba(16,24,40,.12); }
        .save-view-title { min-width:0; }
        .save-view-title h2 { font-size:1.1rem; font-weight:750; margin:0 0 .18rem; overflow-wrap:anywhere; }
        .save-view-subtitle { color:#667085; font-size:.8rem; }
        .save-summary-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.55rem; margin-top:.9rem; }
        .save-summary-card { display:flex; align-items:center; gap:.55rem; min-width:0; border:1px solid #e5eaf1; border-radius:12px; padding:.55rem .7rem; background:#f8fafc; }
        .save-summary-card > i { color:#5274bd; font-size:.9rem; }
        .save-summary-card .label { color:#667085; font-size:.76rem; }
        .save-summary-card .value { color:#1d2939; font-size:.78rem; font-weight:750; }
        .save-section-title { display:flex; justify-content:space-between; align-items:center; gap:.75rem; margin:1.25rem 0 .65rem; }
        .save-section-title h2 { font-size:1rem; font-weight:750; margin:0; }
        .save-version-group { position:relative; border:1px solid #e2e8f0; border-radius:16px; background:#fff; overflow:hidden; margin-bottom:.75rem; box-shadow:0 3px 12px rgba(16,24,40,.035); }
        .save-version-group-heading { display:flex; justify-content:space-between; align-items:center; gap:.75rem; padding:.68rem .85rem; background:linear-gradient(110deg,#f5f8ff,#fbfcfe); border-bottom:1px solid #edf0f4; }
        .save-version-date { display:flex; align-items:center; gap:.65rem; min-width:0; }
        .save-version-date-icon { display:grid; place-items:center; width:32px; height:32px; flex:0 0 32px; border-radius:10px; background:#e9efff; color:#3457a5; font-size:.85rem; }
        .save-version-date-copy { display:flex; flex-direction:column; gap:.05rem; }
        .save-version-date-copy strong { font-size:.82rem; font-weight:750; line-height:1.2; }
        .save-version-date-copy small { color:#667085; font-size:.7rem; }
        .save-version-group-heading > span { white-space:nowrap; color:#667085; font-size:.72rem; border:1px solid #e5eaf1; border-radius:999px; background:#fff; padding:.22rem .5rem; }
        .save-version-list { display:flex; flex-direction:column; }
        .save-version-row { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.4rem .85rem; padding:.65rem .85rem; border-bottom:1px solid #f0f2f5; }
        .save-version-row:last-child { border-bottom:0; }
        .save-version-main { display:flex; align-items:center; gap:.7rem; min-width:0; }
        .save-version-mark { display:grid; place-items:center; width:29px; height:29px; flex:0 0 29px; border-radius:9px; background:#f0f4fb; color:#55709f; font-size:.78rem; }
        .save-version-copy { min-width:0; }
        .save-version-name { display:flex; align-items:center; gap:.45rem; font-size:.8rem; font-weight:700; color:#1d2939; }
        .save-version-meta { display:flex; align-items:center; flex-wrap:wrap; gap:.35rem .8rem; margin-top:.2rem; color:#667085; font-size:.74rem; }
        .save-version-meta span { display:inline-flex; align-items:center; gap:.3rem; }
        .save-latest-badge { border-radius:999px; padding:.13rem .4rem; background:#ecfdf3; color:#067647; font-size:.65rem; font-weight:700; }
        .save-version-actions { display:flex; align-items:center; gap:.45rem; }
        .save-version-actions .btn { border-radius:9px; padding:.34rem .62rem; font-size:.76rem; }
        .save-version-details { grid-column:1 / -1; margin-left:40px; color:#475467; font-size:.76rem; }
        .save-version-details > summary { display:inline-flex; align-items:center; gap:.3rem; cursor:pointer; color:#475467; font-weight:650; list-style:none; }
        .save-version-details > summary::-webkit-details-marker { display:none; }
        .save-version-detail-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:.5rem; padding:.75rem; margin-top:.55rem; border:1px solid #edf0f4; border-radius:10px; background:#f8fafc; }
        .save-version-detail-grid span { display:block; color:#667085; font-size:.68rem; text-transform:uppercase; letter-spacing:.04em; margin-bottom:.15rem; }
        .save-version-detail-grid strong { display:block; overflow-wrap:anywhere; font-size:.75rem; font-weight:650; color:#344054; }
        .save-version-json { margin-top:.65rem; }
        .save-version-json > summary { cursor:pointer; }
        .save-json-preview {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 12px;
            padding: .85rem;
            font-size: .78rem;
            max-height: 260px;
            overflow: auto;
        }
        .save-slot-timeline {
            border: 1px solid #e5ecf5;
            border-radius: 16px;
            background: #fff;
            padding: 1rem;
        }
        .save-slot-pills {
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
            margin-top: .8rem;
        }
        .save-slot-pill {
            min-width: 150px;
            border-radius: 12px;
            padding: .7rem .8rem;
            background: #f8fafc;
            border: 1px solid #e5ecf5;
        }
        .save-slot-pill.best {
            background: #f0fdf4;
            border-color: rgba(22, 163, 74, .28);
        }
        .save-compare-card {
            border: 1px solid #e5ecf5;
            border-radius: 14px;
            background: #fff;
            padding: .95rem 1rem;
        }
        .save-compare-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: .75rem;
            margin-top: .8rem;
        }

        /* Tema escuro */
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-summary-card,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-group,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-slot-timeline,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-compare-card,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-view-hero { background: #161b25; border-color: rgba(255, 255, 255, .08); color: #dbe4ee; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-summary-card .value,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-name { color: #eef2f7; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-summary-card .label { color: #9aa6b6; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-group-heading,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-detail-grid { background:#12161e; border-color:rgba(255,255,255,.08); }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-date-icon { background:#263952; color:#cfe0ff; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-group-heading > span { background:#1c2430; border-color:#303b4b; color:#aab5c5; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-date-copy small { color:#9aa6b6; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-detail-grid strong,
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-details > summary { color:#dbe4ee; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-version-mark { background:#263952; color:#cfe0ff; }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-slot-pill { background: #12161e; border-color: rgba(255, 255, 255, .08); }
        :is([data-theme="dark"], .dark, [data-bs-theme="dark"]) .save-slot-pill.best { background: rgba(34, 197, 94, .12); border-color: rgba(34, 197, 94, .4); }
        @media(max-width:575px) {
            .save-summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .save-summary-card { border-radius:11px; padding:.48rem .55rem; gap:.4rem; }
            .save-summary-card .label { font-size:.7rem; }
            .save-summary-card .value { font-size:.74rem; }
            .save-version-row { padding:.7rem; gap:.5rem; }
            .save-version-main { gap:.55rem; }
            .save-version-actions { grid-column:1 / -1; justify-content:flex-end; }
            .save-version-details { margin-left:0; }
            .save-version-meta { gap:.3rem .55rem; }
            .save-view-hero { padding:.8rem; }
        }
        @media (min-width:576px) and (max-width:760px) {
            .save-summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
        }
    </style>

    <div class="container py-3 save-detail-app">
        <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3">
            <div>
                <h1 class="h5 fw-bold mb-0">{{ __('Saves do jogo') }}</h1>
            </div>
            <a href="{{ route('save.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> {{ __('Todos os saves') }}
            </a>
        </div>

        <div class="save-view-hero mb-3">
            <div class="save-view-head">
                @if(preg_match('/^[A-F0-9]{16}$/i', (string)$titleId))
                    <img class="save-view-icon" src="{{ $icon ?: 'https://api.nlib.cc/nx/' . strtoupper($titleId) . '/icon/512/512/' }}" alt="" width="52" height="52" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'save-view-icon d-inline-flex align-items-center justify-content-center text-muted small',textContent:'{{ substr(strtoupper((string)$titleId), 0, 2) }}'}))">
                @endif
                <div class="save-view-title">
                    <h2>{{ $gameTitle }}</h2>
                    <div class="save-view-subtitle">{{ strtoupper($titleId) }} <span class="mx-1">·</span> {{ $game->console ?? 'Switch' }}</div>
                </div>
            </div>
        </div>

        <div class="save-summary-grid mb-4">
            <div class="save-summary-card">
                <i class="bi bi-archive" aria-hidden="true"></i>
                <span class="label">{{ __('Backups') }}</span>
                <span class="value">{{ number_format((int)($summary['files_count'] ?? 0), 0, ',', '.') }}</span>
            </div>
            <div class="save-summary-card">
                <i class="bi bi-hdd" aria-hidden="true"></i>
                <span class="label">{{ __('Tamanho total') }}</span>
                <span class="value">{{ \App\Models\Utility::human_bytes((int)($summary['total_size_bytes'] ?? 0)) }}</span>
            </div>
            <div class="save-summary-card">
                <i class="bi bi-cloud-check" aria-hidden="true"></i>
                <span class="label">{{ __('Com parser') }}</span>
                <span class="value">{{ number_format((int)($summary['tracked_files_count'] ?? 0), 0, ',', '.') }}</span>
            </div>
            <div class="save-summary-card">
                <i class="bi bi-cloud" aria-hidden="true"></i>
                <span class="label">{{ __('Na nuvem') }}</span>
                <span class="value">{{ number_format((int)($summary['cloud_files_count'] ?? 0), 0, ',', '.') }}</span>
            </div>
        </div>

        @if(isset($achievements))
            <details class="save-achievement-details mb-3">
                <summary>Ver progresso e conquistas deste jogo</summary>
                @include('save.partials.achievements_panel')
            </details>
        @endif

        @php
            $dateGroups = collect($files->items())->groupBy(function ($item) {
                $date = $item->updated_at ?: $item->created_at;
                return $date ? $date->format('Y-m-d') : 'unknown';
            });
        @endphp

        <div class="save-section-title">
            <h2>{{ __('Histórico de backups') }}</h2>
            <span class="small text-muted">{{ __('Mais recentes primeiro') }}</span>
        </div>
        <div class="save-version-groups">
            @forelse($dateGroups as $dateKey => $dateRows)
                @php
                    $dateRows = collect($dateRows)->values();
                    $groupDate = $dateKey !== 'unknown' ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $dateKey) : null;
                    $dateLabel = !$groupDate ? __('Data indisponível') : ($groupDate->isToday() ? __('Hoje') : ($groupDate->isYesterday() ? __('Ontem') : $groupDate->translatedFormat('d/m/Y')));
                @endphp
                <section class="save-version-group">
                    <header class="save-version-group-heading">
                        <div class="save-version-date">
                            <span class="save-version-date-icon" aria-hidden="true"><i class="bi bi-calendar2-check"></i></span>
                            <span class="save-version-date-copy"><strong>{{ $dateLabel }}</strong><small>{{ $groupDate?->translatedFormat('l, d \d\e F') ?? __('Sem data registrada') }}</small></span>
                        </div>
                        <span>{{ number_format($dateRows->count(), 0, ',', '.') }} {{ $dateRows->count() === 1 ? __('backup') : __('backups') }}</span>
                    </header>
                    <div class="save-version-list">
                        @foreach($dateRows as $file)
                            @php
                                $stats = $toArray($file->parsed_stats ?? null);
                                $tools = $toArray($file->parsed_tools ?? null);
                                $profiles = $toArray($file->parsed_profiles ?? null);
                                $npshop = isset($stats['npshop']) && is_array($stats['npshop']) ? $stats['npshop'] : [];
                                $classification = isset($npshop['classification']) && is_array($npshop['classification']) ? $npshop['classification'] : [];
                                $classKey = strtolower((string)($classification['key'] ?? ''));
                                $classLabel = $classLabels[$classKey] ?? null;
                                $progressPercent = $file->progress_percent !== null ? (int) $file->progress_percent : null;
                                $hasCloudFile = trim((string) ($file->gdrive_file_id ?? '')) !== '';
                                $provider = strtolower(trim((string) ($file->storage_provider ?: ($hasCloudFile ? 'google' : 'local'))));
                                $storageText = $hasCloudFile ? ($providerLabels[$provider] ?? strtoupper($provider)) : 'Sem ID de nuvem';
                                $fileDate = optional($file->updated_at)->format('H:i') ?: optional($file->created_at)->format('H:i');
                                $fileName = basename(str_replace('\\', '/', (string) ($file->path ?: $file->gdrive_path ?: 'backup.zip')));
                            @endphp
                            <article class="save-version-row">
                                <div class="save-version-main">
                                    <span class="save-version-mark" aria-hidden="true"><i class="{{ $hasCloudFile ? 'bi bi-cloud-check' : 'bi bi-device-hdd' }}"></i></span>
                                    <div class="save-version-copy">
                                    <div class="save-version-name">
                                        {{ $fileDate ?: __('Backup') }}
                                        @if($loop->parent->first && $loop->first)<span class="save-latest-badge">{{ __('Mais recente') }}</span>@endif
                                    </div>
                                    <div class="save-version-meta">
                                        <span><i class="bi bi-hdd" aria-hidden="true"></i>{{ \App\Models\Utility::human_bytes((int) ($file->size_bytes ?? 0)) }}</span>
                                        <span><i class="{{ $hasCloudFile ? 'bi bi-cloud' : 'bi bi-device-hdd' }}" aria-hidden="true"></i>{{ $storageText }}</span>
                                    </div>
                                    </div>
                                </div>
                                <div class="save-version-actions">
                                    <a href="{{ route('save.download', $file->id) }}" class="btn btn-primary btn-sm"><i class="bi bi-download me-1" aria-hidden="true"></i>{{ __('Baixar') }}</a>
                                </div>
                                <details class="save-version-details">
                                    <summary><i class="bi bi-three-dots" aria-hidden="true"></i>{{ __('Detalhes') }}</summary>
                                    <div class="save-version-detail-grid">
                                        <div><span>Arquivo</span><strong>{{ $fileName }}</strong></div>
                                        <div><span>Perfil</span><strong>
                                            @if(!empty($profiles))
                                                {{ implode(', ', array_map(fn($profile) => $slotDisplayName((string) $profile), $profiles)) }}
                                            @else
                                            {{ $slotDisplayName((string) ($file->slot_name ?: 'unknown')) }}
                                            @endif
                                        </strong></div>
                                        <div><span>Formato</span><strong>{{ $formatLabels[strtolower((string)($file->parsed_format ?? 'unknown'))] ?? strtoupper((string)($file->parsed_format ?? 'unknown')) }}</strong></div>
                                        <div><span>Sincronizado</span><strong>{{ $file->save_timestamp ? \Illuminate\Support\Carbon::parse($file->save_timestamp)->format('d/m/Y H:i:s') : (optional($file->updated_at)->format('d/m/Y H:i:s') ?: optional($file->created_at)->format('d/m/Y H:i:s') ?: '—') }}</strong></div>
                                        <div><span>Dados do save</span><strong>{{ !empty($file->save_data_size) ? \App\Models\Utility::human_bytes((int)$file->save_data_size) : '—' }}</strong></div>
                                        <div><span>Espaço de log</span><strong>{{ !empty($file->journal_size) ? \App\Models\Utility::human_bytes((int)$file->journal_size) : '—' }}</strong></div>
                                        <div><span>Leitura</span><strong>
                                            @if(!empty($stats['edizon']['match']))Leitura avançada
                                            @elseif(!empty($tools))Leitura básica
                                            @else Sem leitura extra @endif
                                        </strong></div>
                                        <div><span>Cloud ID</span><strong>{{ $file->gdrive_file_id ?: '—' }}</strong></div>
                                        <div><span>Hash</span><strong>{{ $file->sha256 ?: '—' }}</strong></div>
                                        <div><span>Caminho</span><strong>{{ $file->gdrive_path ?: $file->path ?: '—' }}</strong></div>
                                    </div>
                                    @if(!empty($stats))
                                        <details class="save-version-json"><summary>Dados de análise</summary><pre class="save-json-preview">{{ json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>
                                    @endif
                                </details>
                            </article>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="alert alert-light border">{{ __('Nenhum save encontrado para este jogo.') }}</div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $files->links() }}
        </div>
    </div>
@endsection
