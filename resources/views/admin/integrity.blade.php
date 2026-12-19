@extends('layouts.admin')

@section('title', __('Integridade de Dados'))
@section('breadcrumb', __('Admin') . ' / ' . __('Integridade'))

@section('content')
    @php
        $missingByConsole = $missingMetadata
            ->getCollection()
            ->groupBy(function ($game) {
                $console = trim((string) ($game->console ?? ''));
                return $console !== '' ? $console : 'Sem console';
            })
            ->sortBy(function ($items, $console) {
                $normalized = strtolower(trim((string) $console));
                return str_contains($normalized, 'switch') ? '0-switch' : '1-' . $normalized;
            });
    @endphp

    <style>
        .integrity-report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem;
        }
        .integrity-report-card {
            border: 1px solid #e5e7eb;
            border-radius: 22px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            padding: 1rem;
        }
        .integrity-modal-table code { font-size: .82rem; }
    </style>

    {{-- ═══════════════════════════════════════════════════════
         SEÇÃO 1: TITLEDB — ATUALIZAÇÕES E TÍTULOS AUSENTES
    ════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-transparent border-0 pt-3 pb-0">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                <div>
                    <h4 class="fw-bold mb-1">Catálogo Titledb</h4>
                    @if($lastSynced)
                        <small class="text-muted">Última sincronização: {{ \Carbon\Carbon::parse($lastSynced)->diffForHumans() }}</small>
                    @else
                        <small class="text-warning">Ainda não sincronizado.</small>
                    @endif
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <form action="{{ route('admin.titledb.sync') }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary" type="submit">Sincronizar versions.txt</button>
                    </form>
                    <form action="{{ route('admin.titledb.sync-enrich') }}" method="POST">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit"
                                onclick="return confirm('Baixa US.en.json (~50 MB). Continuar?')">
                            + Metadados
                        </button>
                    </form>
                </div>
            </div>

            {{-- Stats --}}
            <div class="row g-2 mb-3">
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        <div class="fs-5 fw-bold text-primary">{{ number_format($titledbStats['totalInTitledb']) }}</div>
                        <div class="small text-muted">No Titledb</div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        <div class="fs-5 fw-bold text-success">{{ number_format($titledbStats['totalInB2']) }}</div>
                        <div class="small text-muted">Em B2</div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        <div class="fs-5 fw-bold text-danger">{{ number_format($titledbStats['missingCount']) }}</div>
                        <div class="small text-muted">Ausentes</div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        <div class="fs-5 fw-bold text-warning">{{ number_format($titledbStats['needsUpdate']) }}</div>
                        <div class="small text-muted">Updates disp.</div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        <div class="fs-5 fw-bold text-info">{{ number_format($titledbStats['withMetadata']) }}</div>
                        <div class="small text-muted">Com metadados</div>
                    </div>
                </div>
                <div class="col-6 col-sm-4 col-lg-2">
                    <div class="border rounded-3 text-center py-2 px-1 bg-white">
                        @php
                            $coverage = $titledbStats['totalInTitledb'] > 0
                                ? round($titledbStats['totalInB2'] / $titledbStats['totalInTitledb'] * 100, 1)
                                : 0;
                        @endphp
                        <div class="fs-5 fw-bold">{{ $coverage }}%</div>
                        <div class="small text-muted">Cobertura</div>
                    </div>
                </div>
            </div>

            {{-- Tabs --}}
            <ul class="nav nav-tabs border-0">
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'updates' ? 'active fw-semibold' : '' }}"
                       href="{{ route('admin.integrity', ['tab' => 'updates', 'q' => $search]) }}">
                        Updates pendentes
                        @if($titledbStats['needsUpdate'] > 0)
                            <span class="badge bg-warning text-dark ms-1">{{ number_format($titledbStats['needsUpdate']) }}</span>
                        @endif
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'missing' ? 'active fw-semibold' : '' }}"
                       href="{{ route('admin.integrity', ['tab' => 'missing', 'q' => $search]) }}">
                        Títulos ausentes
                        @if($titledbStats['missingCount'] > 0)
                            <span class="badge bg-danger ms-1">{{ number_format($titledbStats['missingCount']) }}</span>
                        @endif
                    </a>
                </li>
            </ul>
        </div>

        <div class="card-body">
            {{-- Busca --}}
            <form method="GET" action="{{ route('admin.integrity') }}" class="mb-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="input-group" style="max-width:400px">
                    <input type="text" name="q" class="form-control form-control-sm"
                           placeholder="Título ou TitleID…" value="{{ $search }}">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Buscar</button>
                    @if($search)
                        <a href="{{ route('admin.integrity', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-danger">✕</a>
                    @endif
                </div>
            </form>

            {{-- Updates pendentes --}}
            @if($tab === 'updates' && $missingUpdates !== null)
                @if($missingUpdates->isEmpty())
                    <p class="text-muted mb-0">Nenhum update pendente{{ $search ? ' para esta busca' : '' }}.</p>
                @else
                    {{-- Tabela (md+) --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm table-hover align-middle mb-2">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40px"></th>
                                    <th>Título</th>
                                    <th>TitleID</th>
                                    <th class="text-end">Buscar</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($missingUpdates as $row)
                                    <tr>
                                        <td>
                                            @if(!empty($row->icon_url))
                                                <img src="{{ $row->icon_url }}" width="32" height="32" class="rounded" style="object-fit:cover" loading="lazy">
                                            @else
                                                <div class="bg-secondary rounded" style="width:32px;height:32px"></div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold">{{ $row->titledb_title ?: ($row->game_title ?: '—') }}</td>
                                        <td><code class="small">{{ strtoupper($row->base_titleid) }}</code></td>
                                        <td class="text-end">
                                            <code class="small text-success fw-bold">[v{{ $row->titledb_latest }}]</code>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{-- Cards (mobile) --}}
                    <div class="d-md-none">
                        @foreach($missingUpdates as $row)
                            <div class="border rounded-3 p-3 mb-2 bg-white">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    @if(!empty($row->icon_url))
                                        <img src="{{ $row->icon_url }}" width="40" height="40" class="rounded flex-shrink-0" style="object-fit:cover" loading="lazy">
                                    @else
                                        <div class="bg-secondary rounded flex-shrink-0" style="width:40px;height:40px"></div>
                                    @endif
                                    <div style="min-width:0;flex:1 1 0">
                                        <div class="fw-semibold" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $row->titledb_title ?: ($row->game_title ?: '—') }}</div>
                                        <code class="small text-muted">{{ strtoupper($row->base_titleid) }}</code>
                                    </div>
                                </div>
                                <code class="small text-success fw-bold">[v{{ $row->titledb_latest }}]</code>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
                        <small class="text-muted">{{ number_format($missingUpdates->total()) }} resultado(s)</small>
                        {{ $missingUpdates->links() }}
                    </div>
                @endif
            @endif

            {{-- Títulos ausentes --}}
            @if($tab === 'missing' && $missingTitles !== null)
                @if($missingTitles->isEmpty())
                    <p class="text-muted mb-0">Nenhum título ausente{{ $search ? ' para esta busca' : '' }}.</p>
                @else
                    {{-- Tabela (md+) --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-sm table-hover align-middle mb-2">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:40px"></th>
                                    <th>Título</th>
                                    <th>Publisher</th>
                                    <th>TitleID</th>
                                    <th class="text-end">Rating</th>
                                    <th class="text-end">Update disp.</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($missingTitles as $row)
                                    <tr>
                                        <td>
                                            @if(!empty($row->icon_url))
                                                <img src="{{ $row->icon_url }}" width="32" height="32" class="rounded" style="object-fit:cover" loading="lazy">
                                            @else
                                                <div class="bg-light border rounded" style="width:32px;height:32px"></div>
                                            @endif
                                        </td>
                                        <td>
                                            @if(!empty($row->titledb_title))
                                                <span class="fw-semibold">{{ $row->titledb_title }}</span>
                                            @else
                                                <span class="text-muted fst-italic small">Sem metadados</span>
                                            @endif
                                        </td>
                                        <td><small class="text-muted">{{ $row->publisher ?? '—' }}</small></td>
                                        <td><code class="small">{{ strtoupper($row->titleid) }}</code></td>
                                        <td class="text-end">
                                            @if($row->rating)
                                                <span class="badge bg-info text-dark">{{ $row->rating }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($row->latest_update_version > 0)
                                                <span class="badge bg-secondary">v{{ (int)($row->latest_update_version / 65536) }}</span>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    {{-- Cards (mobile) --}}
                    <div class="d-md-none">
                        @foreach($missingTitles as $row)
                            <div class="border rounded-3 p-3 mb-2 bg-white">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    @if(!empty($row->icon_url))
                                        <img src="{{ $row->icon_url }}" width="40" height="40" class="rounded flex-shrink-0" style="object-fit:cover" loading="lazy">
                                    @else
                                        <div class="bg-light border rounded flex-shrink-0" style="width:40px;height:40px"></div>
                                    @endif
                                    <div style="min-width:0;flex:1 1 0">
                                        @if(!empty($row->titledb_title))
                                            <div class="fw-semibold text-truncate">{{ $row->titledb_title }}</div>
                                        @else
                                            <div class="text-muted fst-italic small">Sem metadados</div>
                                        @endif
                                        <code class="small text-muted">{{ strtoupper($row->titleid) }}</code>
                                    </div>
                                    @if($row->rating)
                                        <span class="badge bg-info text-dark flex-shrink-0">{{ $row->rating }}</span>
                                    @endif
                                </div>
                                <div class="d-flex gap-2 flex-wrap align-items-center">
                                    @if($row->publisher)
                                        <span class="small text-muted">{{ $row->publisher }}</span>
                                    @endif
                                    @if($row->latest_update_version > 0)
                                        <span class="badge bg-secondary">update: v{{ $row->latest_update_version }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
                        <small class="text-muted">{{ number_format($missingTitles->total()) }} resultado(s)</small>
                        {{ $missingTitles->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════
         SEÇÃO 2: JOGOS SEM ÍCONE — UPLOAD E VERIFICAÇÃO
    ════════════════════════════════════════════════════════ --}}
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-1 fw-bold text-warning">Jogos sem ícone</h5>
                <p class="small text-muted mb-0">Upload de ícone (obrigatório) e banner (opcional) disponível no modal.</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <form action="{{ route('admin.games.cache-images') }}" method="POST">
                    @csrf
                    <input type="hidden" name="only_missing" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-warning">Resgatar Imagens</button>
                </form>
                <form action="{{ route('admin.integrity.romfs-icons.rebuild-80') }}" method="POST">
                    @csrf
                    <input type="hidden" name="only_missing" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-dark">Rebuild 80x80 romfs/icons</button>
                </form>
            </div>
        </div>
        <div class="card-body">
            @forelse($missingByConsole as $console => $gamesInConsole)
                <div class="mb-4">
                    <h6 class="fw-bold mb-3">
                        {{ $console }}
                        <span class="badge bg-light text-dark border">{{ $gamesInConsole->count() }}</span>
                    </h6>
                    <div class="integrity-report-grid">
                        @foreach($gamesInConsole as $game)
                            <div class="integrity-report-card">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                    <div>
                                        <div class="fw-bold">{{ $game->title ?: $game->filename ?: 'Sem nome' }}</div>
                                        <div class="small text-muted"><code>{{ $game->titleid ?: 'N/A' }}</code></div>
                                    </div>
                                    <span class="badge bg-light text-dark border">{{ strtoupper((string) ($game->storage_provider ?: '-')) }}</span>
                                </div>
                                <div class="small text-muted mb-3">{{ $game->user->name ?? __('Sistema') }}</div>
                                <button type="button"
                                        class="btn btn-sm btn-outline-dark"
                                        data-bs-toggle="modal"
                                        data-bs-target="#integrity-modal-metadata-{{ $game->id }}">
                                    Upload e validar
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted">Todos os jogos possuem ícone.</div>
            @endforelse
        </div>
        <div class="card-footer bg-transparent border-0">
            {{ $missingMetadata->appends(['tab' => $tab, 'q' => $search])->links() }}
        </div>
    </div>

    {{-- Modais de upload/verificação de imagem --}}
    @foreach($missingMetadata as $game)
        <div class="modal fade" id="integrity-modal-metadata-{{ $game->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title">{{ $game->title ?: $game->filename ?: 'Sem nome' }}</h5>
                            <div class="small text-muted"><code>{{ $game->titleid ?: 'N/A' }}</code></div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3">
                                    <div class="small text-muted">Arquivo</div>
                                    <div class="fw-semibold">{{ $game->filename ?: 'N/A' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3">
                                    <div class="small text-muted">Provider</div>
                                    <div class="fw-semibold">{{ strtoupper((string) ($game->storage_provider ?: '-')) }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3">
                                    <div class="small text-muted">Usuário</div>
                                    <div class="fw-semibold">{{ $game->user->name ?? __('Sistema') }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3">
                                    <div class="small text-muted">Game ID</div>
                                    <div class="fw-semibold">#{{ $game->id }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer d-block">
                        <form method="POST" action="{{ route('admin.integrity.games.assets.update', ['gameId' => $game->id]) }}"
                              enctype="multipart/form-data" class="mb-3">
                            @csrf
                            <div class="row g-2 align-items-end">
                                <div class="col-md-5">
                                    <label class="form-label mb-1">Ícone / image (obrigatório, será 512x512)</label>
                                    <input type="file" name="image_file" accept="image/*" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label mb-1">Banner (opcional)</label>
                                    <input type="file" name="banner_file" accept="image/*" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary btn-sm w-100">Salvar</button>
                                </div>
                            </div>
                        </form>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <button type="button"
                                    class="btn btn-outline-dark btn-sm"
                                    data-source-check-url="{{ route('admin.integrity.games.source-check', ['gameId' => $game->id]) }}"
                                    data-source-check-target="source-check-result-{{ $game->id }}">
                                Validar libs/eshop/public/tinfoil
                            </button>
                        </div>
                        <div id="source-check-result-{{ $game->id }}"></div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        (function () {
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-source-check-url]').forEach(function (button) {
                    button.addEventListener('click', async function () {
                        const url = button.getAttribute('data-source-check-url');
                        const targetId = button.getAttribute('data-source-check-target');
                        const target = document.getElementById(targetId);
                        if (!url || !target) return;
                        target.innerHTML = '<span class="text-muted">Validando…</span>';
                        button.disabled = true;
                        try {
                            const resp = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                            const data = await resp.json().catch(() => ({}));
                            if (!resp.ok || !data.sources) {
                                target.innerHTML = '<span class="text-danger">Falha ao validar.</span>';
                                return;
                            }
                            const labels = { libs: 'libs', eshop: 'eshop', public: 'public', tinfoil: 'tinfoil', romfs_icon_80: 'romfs 80x80' };
                            target.innerHTML = Object.keys(labels).map(function (key) {
                                const s = data.sources[key] || {};
                                const tone = s.found ? 'success' : 'secondary';
                                const detail = s.detail ? ' — ' + String(s.detail) : '';
                                return '<div class="small mb-1"><span class="badge bg-' + tone + ' me-1">' + labels[key] + '</span>' + (s.found ? 'Encontrado' : 'Sem resultado') + detail + '</div>';
                            }).join('');
                        } catch (e) {
                            target.innerHTML = '<span class="text-danger">Erro de conexão.</span>';
                        } finally {
                            button.disabled = false;
                        }
                    });
                });
            });
        })();
    </script>
@endsection
