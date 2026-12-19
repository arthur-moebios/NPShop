@extends('layouts.admin')

@section('title', 'Cheats NPShop')
@section('breadcrumb', 'Comunidade / Cheats')

@section('content')
    <style>
        .cheats-shell .card {
            border-radius: 24px;
        }

        .cheats-shell .cheats-hero {
            background: linear-gradient(180deg, #ffffff 0%, #fbfcff 100%);
            border: 1px solid #e7ecf3;
            box-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
            color: #111827;
        }

        .cheats-shell .cheats-hero-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .cheats-shell .cheats-hero-copy {
            min-width: 0;
        }

        .cheats-shell .cheats-hero-copy h1 {
            color: #111827;
            letter-spacing: -0.03em;
        }

        .cheats-shell .cheats-kicker {
            font-size: .78rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #e60012;
        }

        .cheats-shell .cheats-hero-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: .55rem;
        }

        .cheats-shell .cheats-hero-search {
            margin-top: 1rem;
        }

        .cheats-shell .cheats-hero-search .input-group {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
        }

        .cheats-shell .cheats-hero-search .input-group-text,
        .cheats-shell .cheats-hero-search .form-control {
            min-height: 52px;
            border-color: #dbe4f1;
            background: #fff;
        }

        .cheats-shell .cheats-hero-search .btn {
            min-width: 112px;
            font-weight: 700;
        }

        .cheats-shell .cheats-hint {
            margin-top: .8rem;
            display: flex;
            flex-wrap: wrap;
            gap: .55rem;
        }

        .cheats-shell .cheats-hint-chip {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            border-radius: 999px;
            padding: .4rem .72rem;
            border: 1px solid #dbe4f1;
            background: #fff;
            color: #475569;
            font-size: .8rem;
            font-weight: 600;
        }

        .cheats-shell .cheats-quick-filters {
            display: flex;
            flex-wrap: wrap;
            gap: .6rem;
            margin-bottom: 1rem;
        }

        .cheats-shell .cheats-quick-chip {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            padding: .6rem .95rem;
            border-radius: 999px;
            border: 1px solid #d8e0ec;
            background: #fff;
            color: #334155;
            text-decoration: none;
            font-weight: 700;
            font-size: .88rem;
        }

        .cheats-shell .cheats-quick-chip.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }

        .cheats-shell .cheat-snippet-preview {
            max-height: 220px;
            overflow: auto;
            background: #05060d;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, .05);
        }

        .cheats-shell .cheat-meta-field {
            border-radius: 14px;
            border: 1px solid rgba(15, 23, 42, .08);
            background: #f8fafc;
        }

        .cheats-shell .game-card-kicker {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-bottom: .75rem;
        }

        .cheats-shell .game-card-kicker .chip {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            border-radius: 999px;
            padding: .34rem .6rem;
            background: #f3f7fb;
            border: 1px solid #dce7f2;
            color: #334155;
            font-size: .75rem;
            font-weight: 700;
            line-height: 1;
            text-decoration: none;
        }

        .cheats-shell .cheats-toolbar {
            border: 1px solid #e2e8f0;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }

        .cheats-shell .cheats-kpi {
            border-radius: 999px;
            padding: .55rem .9rem;
            background: #fff;
            color: #334155;
            border: 1px solid #dbe4f1;
            font-weight: 700;
        }

        .cheats-shell .cheats-summary-card {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
        }

        .cheats-shell .letter-filter .btn {
            border-radius: 999px;
            min-width: 2.5rem;
            min-height: 2.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding-inline: .9rem;
            white-space: nowrap;
            font-weight: 700;
        }

        .cheats-shell .letter-filter .btn-letter-all {
            min-width: 3.8rem;
        }

        @media (max-width: 768px) {
            .cheats-shell .cheats-hero-top {
                flex-direction: column;
                align-items: stretch;
            }

            .cheats-shell .cheats-hero-meta {
                justify-content: flex-start;
            }

            .cheats-shell .cheats-hero-search .btn {
                min-width: 96px;
            }
        }
    </style>

    <div class="row cheats-shell">
        <div class="col-12">
            @include('partials.library_theme')

            @if(session('success'))
                <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
                    <div class="fw-semibold">{{ session('success') }}</div>
                    @if(session('import_summary'))
                        @php $importSummary = session('import_summary'); @endphp
                        <div class="small mt-2">
                            Criados: <strong>{{ (int) ($importSummary['created'] ?? 0) }}</strong> ·
                            Atualizados: <strong>{{ (int) ($importSummary['updated'] ?? 0) }}</strong> ·
                            Ignorados: <strong>{{ (int) ($importSummary['skipped'] ?? 0) }}</strong>
                        </div>
                    @endif
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card border-0 shadow-sm library-shell">
                <div class="card-body">
                    <div class="library-hero cheats-hero rounded-3 mb-4">
                        <div class="cheats-hero-top">
                            <div class="cheats-hero-copy">
                                <div class="cheats-kicker">Biblioteca de Cheats</div>
                                <h1 class="h4 fw-bold mb-1"><i class="bi bi-joystick me-2"></i> Cheats NPShop</h1>
                                <p class="nps-page-subtitle mb-0">Procure o jogo, confirme o build e copie só o código que faz sentido para a sua versão.</p>
                            </div>
                            <div class="cheats-hero-meta">
                                <span class="cheats-kpi"><i class="bi bi-collection-fill me-1"></i> {{ $cheatsTotal ?? $cheats->total() }} cheats</span>
                                <span class="cheats-kpi"><i class="bi bi-check2-circle me-1"></i> {{ $validationSummary['works'] ?? 0 }} ok</span>
                                <span class="cheats-kpi"><i class="bi bi-x-circle me-1"></i> {{ $validationSummary['fails'] ?? 0 }} falhas</span>
                                <form action="" method="POST" id="configSyncCheatSlipsForm" class="d-none">
                                    @csrf
                                </form>
                                <button type="button" class="btn btn-dark fw-semibold" onclick="syncCheatSlipsPrompt()">
                                    <i class="bi bi-arrow-repeat me-1"></i> CheatSlips Sync
                                </button>
                                <button type="button" class="btn btn-light fw-semibold" data-bs-toggle="modal" data-bs-target="#createCheatModal">
                                    <i class="bi bi-upload me-1"></i> Enviar cheat
                                </button>
                            </div>
                        </div>
                        <form action="{{ route('cheats.manage') }}" method="GET" class="cheats-hero-search">
                            @if($activeLetter)
                                <input type="hidden" name="letter" value="{{ $activeLetter }}">
                            @endif
                            @if($quickFilter)
                                <input type="hidden" name="quick" value="{{ $quickFilter }}">
                            @endif
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" name="q" value="{{ $term }}" class="form-control border-start-0 ps-0" placeholder="Jogo, TitleID, PID, build ou categoria">
                                <button class="btn btn-primary" type="submit">Buscar</button>
                            </div>
                        </form>
                        <div class="cheats-hint">
                            <span class="cheats-hint-chip"><i class="bi bi-search"></i> Busque por jogo ou `TitleID`</span>
                            <span class="cheats-hint-chip"><i class="bi bi-cpu"></i> Confira o build antes de copiar</span>
                            <span class="cheats-hint-chip"><i class="bi bi-check2-circle"></i> Use validações como sinal, não garantia</span>
                        </div>
                    </div>

                    <div class="cheats-quick-filters">
                        <a class="cheats-quick-chip {{ !$quickFilter ? 'active' : '' }}"
                           href="{{ route('cheats.manage', request()->except(['quick', 'page'])) }}">
                            <i class="bi bi-grid"></i> Tudo
                        </a>
                        <a class="cheats-quick-chip {{ $quickFilter === 'trusted' ? 'active' : '' }}"
                           href="{{ route('cheats.manage', array_merge(request()->except(['page']), ['quick' => 'trusted', 'page' => 1])) }}">
                            <i class="bi bi-check2-circle"></i> Funcionou mais
                        </a>
                        <a class="cheats-quick-chip {{ $quickFilter === 'unverified' ? 'active' : '' }}"
                           href="{{ route('cheats.manage', array_merge(request()->except(['page']), ['quick' => 'unverified', 'page' => 1])) }}">
                            <i class="bi bi-question-circle"></i> Sem validação
                        </a>
                        <a class="cheats-quick-chip {{ $quickFilter === 'builds' ? 'active' : '' }}"
                           href="{{ route('cheats.manage', array_merge(request()->except(['page']), ['quick' => 'builds', 'page' => 1])) }}">
                            <i class="bi bi-cpu"></i> Com build definido
                        </a>
                    </div>

                    @if(!empty($letters))
                        <div class="letter-filter d-flex flex-nowrap gap-2 overflow-auto py-2 mb-4">
                            <a class="btn btn-sm btn-letter-all {{ is_null($activeLetter) ? 'btn-primary' : 'btn-outline-secondary' }}"
                               href="{{ route('cheats.manage', request()->except(['page', 'letter'])) }}">
                                {{ __('Todos') }}
                            </a>
                            @foreach($letters as $letter)
                                <a class="btn btn-sm {{ $activeLetter === $letter ? 'btn-primary' : 'btn-outline-secondary' }}"
                                   href="{{ route('cheats.manage', array_merge(request()->except(['page', 'letter']), ['letter' => $letter, 'page' => 1])) }}">
                                    {{ $letter }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @include('cheats.partials.game_groups_grid', [
                        'gameGroups' => $gameGroups,
                        'showValidationForm' => true,
                        'modalPrefix' => 'manage',
                        'emptyMessage' => 'Nenhum cheat encontrado para os filtros aplicados.',
                    ])

                    <div class="d-flex justify-content-center mt-4">
                        {{ $cheats->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('cheats.partials.create_modal')
@endsection

@section('script')
    <script>
        document.addEventListener('click', function (event) {
            const snippetButton = event.target.closest('[data-copy-snippet]');
            if (snippetButton) {
                copyText(snippetButton, snippetButton.dataset.copySnippet || '', event);
                return;
            }

            const fieldButton = event.target.closest('[data-copy-field]');
            if (fieldButton) {
                copyText(fieldButton, fieldButton.dataset.copyField || '', event);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const shouldOpenModal = {{ $errors->any() ? 'true' : 'false' }};
            const modalEl = document.getElementById('createCheatModal');
            const fileInput = document.querySelector('[data-cheat-file-input]');
            const codeInput = document.querySelector('textarea[name="code_snippet"]');
            const previewText = document.querySelector('[data-cheat-preview-text]');
            const previewList = document.querySelector('[data-cheat-preview-list]');
            const compatList = document.querySelector('[data-cheat-compat-list]');
            const gameLookupInput = document.querySelector('[data-cheat-game-lookup]');
            const gameLookupList = document.getElementById('cheat-game-lookup-list');
            const gameTitleHidden = document.querySelector('[data-cheat-game-title-hidden]');
            const titleIdInput = document.querySelector('[data-cheat-titleid-input]');
            const buildInput = document.querySelector('[data-cheat-build-input]');
            const pidInput = document.querySelector('[data-cheat-pid-input]');
            const buildSuggestions = document.querySelector('[data-cheat-build-suggestions]');
            const buildHint = document.querySelector('[data-cheat-build-hint]');
            const gameSearchUrl = @json(route('cheats.tools.games'));
            const buildSearchUrl = @json(route('cheats.tools.builds'));
            const analyzeUploadUrl = @json(route('cheats.analyze'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const gameLookupOptions = new Map();
            let gameLookupTimeout = null;
            let buildLookupTimeout = null;

            function parsePreview(content) {
                const normalized = String(content || '').replace(/^\uFEFF/, '').trim();
                if (!normalized) {
                    return { total: 0, names: [] };
                }

                const names = [];
                normalized.split(/\r?\n/).forEach((line) => {
                    const match = line.trim().match(/^\[(.+)\]\s*$/);
                    if (match) {
                        names.push(match[1].trim());
                    }
                });

                if (!names.length) {
                    return { total: 1, names: [] };
                }

                return { total: names.length, names: names.slice(0, 8) };
            }

            function renderPreviewNames(names, total) {
                if (!previewList) {
                    return;
                }

                previewList.innerHTML = '';
                names.forEach((name) => {
                    const chip = document.createElement('span');
                    chip.className = 'badge rounded-pill text-bg-secondary';
                    chip.textContent = name;
                    previewList.appendChild(chip);
                });

                if (total > names.length) {
                    const extra = document.createElement('span');
                    extra.className = 'badge rounded-pill text-bg-light border text-muted';
                    extra.textContent = `+${total - names.length} outros`;
                    previewList.appendChild(extra);
                }
            }

            function updatePreview(content, sourceLabel) {
                if (!previewText) {
                    return;
                }

                const parsed = parsePreview(content);
                const total = parsed.total;
                if (!total) {
                    previewText.textContent = 'Nenhum arquivo analisado ainda.';
                    renderPreviewNames([], 0);
                    return;
                }

                previewText.textContent = `${total} cheat(s) detectado(s) via ${sourceLabel}.`;
                renderPreviewNames(parsed.names, total);
                if (compatList) {
                    compatList.innerHTML = '';
                }
            }

            function normalizeTitleId(value) {
                const match = String(value || '').toUpperCase().match(/([A-F0-9]{16})/);
                return match ? match[1] : '';
            }

            function normalizeBuildId(value) {
                const match = String(value || '').toUpperCase().match(/([A-F0-9]{16})/);
                return match ? match[1] : '';
            }

            function updateBuildSuggestions(items) {
                if (!buildSuggestions) {
                    return;
                }
                buildSuggestions.innerHTML = '';

                if (!Array.isArray(items) || items.length === 0) {
                    if (buildHint) {
                        buildHint.textContent = 'Sem BIDs compatíveis encontrados para este TitleID.';
                    }
                    return;
                }

                if (buildHint) {
                    buildHint.textContent = `BIDs compatíveis encontrados: ${items.length}. Clique para preencher.`;
                }

                items.slice(0, 16).forEach((bid) => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'btn btn-sm btn-outline-secondary';
                    chip.textContent = bid;
                    chip.addEventListener('click', function () {
                        if (buildInput && !buildInput.value.trim()) {
                            buildInput.value = bid;
                        }
                        if (pidInput && !pidInput.value.trim()) {
                            pidInput.value = bid;
                        }
                    });
                    buildSuggestions.appendChild(chip);
                });
            }

            function inferMetaFromText(content, fileName) {
                const text = String(content || '');
                const lines = text.split(/\r?\n/);
                let inferredTitleId = '';
                let inferredBid = '';

                lines.forEach((line) => {
                    const titleMatch = line.trim().match(/^@titleid\s*:\s*(.+)$/i);
                    if (!inferredTitleId && titleMatch) {
                        inferredTitleId = normalizeTitleId(titleMatch[1]);
                    }

                    const bidMatch = line.trim().match(/^@(build|build_label|pid)\s*:\s*(.+)$/i);
                    if (!inferredBid && bidMatch) {
                        inferredBid = normalizeBuildId(bidMatch[2]);
                    }
                });

                const baseName = String(fileName || '').replace(/\.[^.]+$/, '');
                if (!inferredBid) {
                    inferredBid = normalizeBuildId(baseName);
                }

                return { inferredTitleId, inferredBid };
            }

            function applyInferredMeta(meta) {
                if (!meta) {
                    return;
                }
                if (titleIdInput && !titleIdInput.value.trim() && meta.inferredTitleId) {
                    titleIdInput.value = meta.inferredTitleId;
                    fetchBuildsForTitle(meta.inferredTitleId);
                }
                if (buildInput && !buildInput.value.trim() && meta.inferredBid) {
                    buildInput.value = meta.inferredBid;
                }
                if (pidInput && !pidInput.value.trim() && meta.inferredBid) {
                    pidInput.value = meta.inferredBid;
                }
            }

            function fetchBuildsForTitle(rawTitleId) {
                const titleId = normalizeTitleId(rawTitleId);
                if (!titleId) {
                    updateBuildSuggestions([]);
                    return;
                }

                if (buildLookupTimeout) {
                    clearTimeout(buildLookupTimeout);
                }
                buildLookupTimeout = setTimeout(async function () {
                    try {
                        const response = await fetch(`${buildSearchUrl}?titleid=${encodeURIComponent(titleId)}`, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        });
                        if (!response.ok) {
                            updateBuildSuggestions([]);
                            return;
                        }
                        const payload = await response.json();
                        const bids = Array.isArray(payload?.bids) ? payload.bids : [];
                        updateBuildSuggestions(bids);
                    } catch (_) {
                        updateBuildSuggestions([]);
                    }
                }, 150);
            }

            async function analyzeUploadOnServer(file) {
                if (!file || !analyzeUploadUrl || !csrfToken) {
                    return null;
                }

                const form = new FormData();
                form.append('cheats_file', file);
                form.append('title', document.querySelector('input[name="title"]')?.value || '');

                const response = await fetch(analyzeUploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: form,
                });

                if (!response.ok) {
                    return null;
                }

                return response.json();
            }

            function applyServerAnalysis(payload) {
                if (!payload || payload.ok !== true) {
                    return;
                }

                const total = Number(payload.total_entries || 0);
                const titleIds = Array.isArray(payload.titleids) ? payload.titleids : [];
                const bids = Array.isArray(payload.bids) ? payload.bids : [];
                const sample = Array.isArray(payload.sample) ? payload.sample : [];

                if (previewText) {
                    if (total > 0) {
                        previewText.textContent = `${total} cheat(s) detectado(s) pelo servidor. TitleIDs: ${titleIds.length}. BIDs detectados: ${bids.length}.`;
                    } else {
                        previewText.textContent = 'Nenhum bloco de cheat válido detectado no arquivo.';
                    }
                }

                renderPreviewNames(
                    sample
                        .map((item) => String(item?.title || '').trim())
                        .filter(Boolean)
                        .slice(0, 8),
                    total
                );

                if (compatList) {
                    compatList.innerHTML = '';
                    sample.slice(0, 12).forEach((item) => {
                        const row = document.createElement('div');
                        row.className = 'small d-flex justify-content-between align-items-center border rounded px-2 py-1 bg-white';

                        const left = document.createElement('span');
                        const title = String(item?.title || 'Cheat').trim();
                        const titleId = String(item?.titleid || '').trim();
                        const bid = String(item?.bid || '').trim();
                        left.textContent = `${title}${titleId ? ` | ${titleId}` : ''}${bid ? ` | ${bid}` : ''}`;

                        const status = document.createElement('span');
                        const compatible = item?.compatible;
                        if (compatible === true) {
                            status.className = 'badge text-bg-success';
                            status.textContent = 'compatível';
                        } else if (compatible === false) {
                            status.className = 'badge text-bg-danger';
                            status.textContent = 'incompatível';
                        } else {
                            status.className = 'badge text-bg-secondary';
                            status.textContent = 'sem referência';
                        }

                        row.appendChild(left);
                        row.appendChild(status);
                        compatList.appendChild(row);
                    });
                }

                if (titleIdInput && !titleIdInput.value.trim() && titleIds.length === 1) {
                    titleIdInput.value = titleIds[0];
                    fetchBuildsForTitle(titleIds[0]);
                }

                if (buildInput && !buildInput.value.trim() && bids.length === 1) {
                    buildInput.value = bids[0];
                }
                if (pidInput && !pidInput.value.trim() && bids.length === 1) {
                    pidInput.value = bids[0];
                }

                if (titleIds.length === 1) {
                    const byTitle = payload.compatible_bids_by_titleid || {};
                    const compatible = Array.isArray(byTitle[titleIds[0]]) ? byTitle[titleIds[0]] : [];
                    if (compatible.length) {
                        updateBuildSuggestions(compatible);
                    }
                }
            }

            async function searchGames(rawQuery) {
                const query = String(rawQuery || '').trim();
                if (!gameLookupList) {
                    return;
                }
                gameLookupList.innerHTML = '';
                gameLookupOptions.clear();

                if (query.length < 2) {
                    return;
                }

                try {
                    const response = await fetch(`${gameSearchUrl}?q=${encodeURIComponent(query)}`, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    if (!response.ok) {
                        return;
                    }

                    const payload = await response.json();
                    const items = Array.isArray(payload?.items) ? payload.items : [];
                    items.slice(0, 20).forEach((item) => {
                        const titleId = normalizeTitleId(item.titleid || '');
                        if (!titleId) {
                            return;
                        }

                        const title = String(item.title || '').trim() || titleId;
                        const label = `${title} (${titleId})`;
                        const option = document.createElement('option');
                        option.value = label;
                        gameLookupList.appendChild(option);
                        gameLookupOptions.set(label, { titleid: titleId, title });
                    });
                } catch (_) {
                    // ignore network errors on lookup
                }
            }

            if (codeInput) {
                codeInput.addEventListener('input', function () {
                    if (fileInput && fileInput.files && fileInput.files.length > 0) {
                        return;
                    }
                    updatePreview(codeInput.value, 'texto manual');
                });

                if (codeInput.value.trim() !== '') {
                    updatePreview(codeInput.value, 'texto manual');
                }
            }

            if (fileInput) {
                fileInput.addEventListener('change', async function () {
                    const file = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
                    if (!file) {
                        updatePreview(codeInput ? codeInput.value : '', 'texto manual');
                        return;
                    }

                    if (file.name.toLowerCase().endsWith('.zip')) {
                        if (previewText) {
                            previewText.textContent = `Arquivo ${file.name} selecionado. Analisando no servidor...`;
                        }
                        renderPreviewNames([], 0);
                    }

                    const serverAnalysis = await analyzeUploadOnServer(file);
                    if (serverAnalysis && serverAnalysis.ok) {
                        applyServerAnalysis(serverAnalysis);
                    }

                    if (!file.name.toLowerCase().endsWith('.zip')) {
                        const reader = new FileReader();
                        reader.onload = function (event) {
                            const content = String(event.target?.result || '');
                            if (!(serverAnalysis && serverAnalysis.ok)) {
                                updatePreview(content, `arquivo ${file.name}`);
                            }
                            applyInferredMeta(inferMetaFromText(content, file.name));
                        };
                        reader.onerror = function () {
                            if (previewText) {
                                previewText.textContent = 'Não foi possível ler o arquivo selecionado.';
                            }
                        };
                        reader.readAsText(file);
                    }
                });
            }

            if (titleIdInput) {
                titleIdInput.addEventListener('input', function () {
                    const normalized = normalizeTitleId(titleIdInput.value);
                    if (normalized && normalized !== titleIdInput.value.trim().toUpperCase()) {
                        titleIdInput.value = normalized;
                    }
                    fetchBuildsForTitle(normalized);
                });

                if (titleIdInput.value.trim() !== '') {
                    titleIdInput.value = normalizeTitleId(titleIdInput.value) || titleIdInput.value.trim().toUpperCase();
                    fetchBuildsForTitle(titleIdInput.value);
                }
            }

            if (gameLookupInput) {
                gameLookupInput.addEventListener('input', function () {
                    if (gameLookupTimeout) {
                        clearTimeout(gameLookupTimeout);
                    }
                    gameLookupTimeout = setTimeout(function () {
                        searchGames(gameLookupInput.value);
                    }, 160);
                });

                gameLookupInput.addEventListener('change', function () {
                    const selected = gameLookupOptions.get(gameLookupInput.value);
                    if (selected) {
                        if (titleIdInput) {
                            titleIdInput.value = selected.titleid;
                            fetchBuildsForTitle(selected.titleid);
                        }
                        if (gameTitleHidden) {
                            gameTitleHidden.value = selected.title;
                        }
                        return;
                    }

                    const inferredTitleId = normalizeTitleId(gameLookupInput.value);
                    if (inferredTitleId && titleIdInput) {
                        titleIdInput.value = inferredTitleId;
                        fetchBuildsForTitle(inferredTitleId);
                    }
                    if (gameTitleHidden) {
                        const stripped = gameLookupInput.value.replace(/\([A-F0-9]{16}\)\s*$/i, '').trim();
                        gameTitleHidden.value = stripped;
                    }
                });
            }

            if (shouldOpenModal && modalEl) {
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }
        });

        function copyText(button, text, event) {
            if (!text) {
                return;
            }

            event?.preventDefault();
            navigator.clipboard.writeText(text).then(function () {
                const original = button.dataset.originalText ?? button.innerHTML;
                button.dataset.originalText = original;
                button.innerHTML = '{{ __('Copiado!') }}';
                setTimeout(function () {
                    button.innerHTML = original;
                }, 1500);
            });
        }
        function syncCheatSlipsPrompt() {
            const titleId = prompt("Informe o Title ID (16 caracteres) para sincronizar do CheatSlips:");
            if (!titleId || titleId.trim().length !== 16) {
                if (titleId) alert("Title ID inválido. Deve ter 16 caracteres hexadecimais.");
                return;
            }

            const form = document.getElementById('configSyncCheatSlipsForm');
            form.action = `/cheats/sync-cheatslips/${titleId.trim().toUpperCase()}`;
            form.submit();
        }
    </script>
@endsection
