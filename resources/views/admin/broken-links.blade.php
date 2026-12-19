@extends('layouts.admin')
@section('title', 'Links Quebrados')
@section('breadcrumb', 'Links Quebrados')

@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex flex-wrap gap-2 align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-1">Painel de Links Quebrados</h4>
                            <small class="text-muted">Somente super admin. Biblioteca comunitária e premium.</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-danger btn-sm" onclick="runManualBrokenReportsValidation()">
                                <i class="fas fa-stethoscope me-1"></i> Validar reports manuais
                            </button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-arrow-left me-1"></i> Voltar ao Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Suspeitas Abertas</div>
                        <div class="h4 mb-0">{{ number_format((int)$metrics['suspects_open']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Quebras Confirmadas</div>
                        <div class="h4 mb-0">{{ number_format((int)$metrics['confirmed']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Devices Distintos</div>
                        <div class="h4 mb-0">{{ number_format((int)$metrics['distinct_devices']) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">Jogos com 10+ Devices</div>
                        <div class="h4 mb-0">{{ number_format((int)$metrics['games_with_10_plus_devices']) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.broken-links.index') }}" class="row g-2">
                    <div class="col-md-4">
                        <input type="search" class="form-control" name="q" value="{{ $search }}"
                               placeholder="Buscar por título, titleid, arquivo...">
                    </div>
                    <div class="col-md-3">
                        <select name="library" class="form-select">
                            <option value="">Todas bibliotecas</option>
                            <option value="community" @selected($library === 'community')>Community</option>
                            <option value="premium" @selected($library === 'premium')>Premium</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select">
                            <option value="">Todos status</option>
                            <option value="active" @selected($status === 'active')>Ativos</option>
                            <option value="deleted" @selected($status === 'deleted')>Soft deleted</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-grid">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-filter me-1"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="d-md-none">
            @php
                $providerLabelMap = [
                    'google' => 'Google',
                    'onedrive' => 'OneDrive',
                    'b2' => 'B2',
                ];
            @endphp
            @forelse($games as $game)
                @php
                    $providerKey = strtolower(trim((string)($game->storage_provider ?? 'google')));
                    $providerLabel = $providerLabelMap[$providerKey] ?? ucfirst($providerKey ?: 'Google');
                    $isPremiumCatalog = $providerKey === 'b2';
                    $mirrorMetaKey = (string)($game->titleid ?? '') . '|' . ($isPremiumCatalog ? 'premium' : 'community');
                    $mirrorMeta = $mirrorMetaByTitleId[$mirrorMetaKey] ?? ['mirrors_count' => 0, 'providers' => []];
                    $mirrorProviders = collect($mirrorMeta['providers'] ?? [])
                        ->map(fn($p) => $providerLabelMap[$p] ?? ucfirst($p))
                        ->values()
                        ->all();
                @endphp
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-semibold">{{ $game->title ?: 'Sem título' }}</div>
                                <div class="small text-muted">{{ $game->titleid ?: '-' }}</div>
                                <div class="small text-muted">Owner: {{ $game->user->name ?? 'N/A' }}</div>
                            </div>
                            <span class="badge bg-light text-dark border">{{ $providerLabel }}</span>
                        </div>

                        <div class="small mb-2">
                            <strong>Mirrors:</strong>
                            @if(($mirrorMeta['mirrors_count'] ?? 0) > 0)
                                {{ (int)$mirrorMeta['mirrors_count'] }} ({{ implode(', ', $mirrorProviders) }})
                            @else
                                <span class="text-muted">Sem mirrors</span>
                            @endif
                        </div>

                        <div class="small mb-2">
                            <div>Total: <strong>{{ (int)$game->reports_total }}</strong></div>
                            <div class="text-primary">Devices: <strong>{{ (int)($game->reports_distinct_devices ?? 0) }}</strong></div>
                            <div class="text-danger">Abertos: <strong>{{ (int)$game->reports_open }}</strong></div>
                            <div class="text-success">Confirmados: <strong>{{ (int)$game->reports_confirmed }}</strong></div>
                            <div class="text-muted">Origem: app/homebrew/usuário</div>
                        </div>

                        <div class="small mb-2">
                            <div>Reason: <strong>{{ $game->last_broken_reason ?: '-' }}</strong></div>
                            <div>HTTP: <strong>{{ $game->last_broken_http_code ?: '-' }}</strong></div>
                            <div class="text-muted">{{ $game->last_broken_at ? \Illuminate\Support\Carbon::parse($game->last_broken_at)->format('d/m/Y H:i') : '-' }}</div>
                        </div>

                        <div class="d-flex gap-2 flex-wrap align-items-center">
                            <button type="button" class="btn btn-sm btn-outline-dark" onclick="verifyBrokenGamePfs0({{ (int)$game->id }})">
                                <i class="fas fa-vial me-1"></i> Verificar PFS0
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="resolveBrokenGame({{ (int)$game->id }})">
                                <i class="fas fa-check-circle me-1"></i> Resolver
                            </button>
                            @if($game->trashed())
                                <span class="badge bg-danger">Soft Deleted</span>
                                <form method="POST" action="{{ route('admin.broken-links.restore', $game->id) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-outline-success" type="submit">
                                        <i class="fas fa-undo me-1"></i> Restaurar
                                    </button>
                                </form>
                            @else
                                <span class="badge bg-success">Ativo</span>
                            @endif
                            @if($game->user_id)
                                <a href="{{ route('admin.users.show', ['id' => $game->user_id, 'section' => 'games']) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-user me-1"></i> Dono
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body text-center text-muted py-4">Nenhum registro encontrado.</div>
                </div>
            @endforelse
        </div>

        <div class="card border-0 shadow-sm d-none d-md-block">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Jogo</th>
                        <th>Provider</th>
                        <th>Mirrors</th>
                        <th>Relatórios</th>
                        <th>Último Diagnóstico</th>
                        <th>Status</th>
                        <th class="text-end">Ações</th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $providerLabelMap = [
                            'google' => 'Google',
                            'onedrive' => 'OneDrive',
                            'b2' => 'B2',
                        ];
                    @endphp
                    @forelse($games as $game)
                        @php
                            $providerKey = strtolower(trim((string)($game->storage_provider ?? 'google')));
                            $providerLabel = $providerLabelMap[$providerKey] ?? ucfirst($providerKey ?: 'Google');
                            $isPremiumCatalog = $providerKey === 'b2';
                            $mirrorMetaKey = (string)($game->titleid ?? '') . '|' . ($isPremiumCatalog ? 'premium' : 'community');
                            $mirrorMeta = $mirrorMetaByTitleId[$mirrorMetaKey] ?? ['mirrors_count' => 0, 'providers' => []];
                            $mirrorProviders = collect($mirrorMeta['providers'] ?? [])
                                ->map(fn($p) => $providerLabelMap[$p] ?? ucfirst($p))
                                ->values()
                                ->all();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $game->title ?: 'Sem título' }}</div>
                                <div class="small text-muted">{{ $game->titleid ?: '-' }}</div>
                                <div class="small text-muted">Owner: {{ $game->user->name ?? 'N/A' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $providerLabel }}</span>
                            </td>
                            <td>
                                @if(($mirrorMeta['mirrors_count'] ?? 0) > 0)
                                    <span class="badge bg-secondary">{{ (int)$mirrorMeta['mirrors_count'] }}</span>
                                    <div class="small text-muted">{{ implode(', ', $mirrorProviders) }}</div>
                                @else
                                    <span class="text-muted small">Sem mirrors</span>
                                @endif
                            </td>
                            <td>
                                <div class="small">Total: <strong>{{ (int)$game->reports_total }}</strong></div>
                                <div class="small text-primary">Devices: <strong>{{ (int)($game->reports_distinct_devices ?? 0) }}</strong></div>
                                <div class="small text-danger">Abertos: <strong>{{ (int)$game->reports_open }}</strong></div>
                                <div class="small text-success">Confirmados: <strong>{{ (int)$game->reports_confirmed }}</strong></div>
                                <div class="small text-muted">Origem: app/homebrew/usuário</div>
                            </td>
                            <td>
                                <div class="small">Reason: <strong>{{ $game->last_broken_reason ?: '-' }}</strong></div>
                                <div class="small">HTTP: <strong>{{ $game->last_broken_http_code ?: '-' }}</strong></div>
                                <div class="small text-muted">{{ $game->last_broken_at ? \Illuminate\Support\Carbon::parse($game->last_broken_at)->format('d/m/Y H:i') : '-' }}</div>
                            </td>
                            <td>
                                @if($game->trashed())
                                    <span class="badge bg-danger">Soft Deleted</span>
                                @else
                                    <span class="badge bg-success">Ativo</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                <button type="button" class="btn btn-sm btn-outline-dark" onclick="verifyBrokenGamePfs0({{ (int)$game->id }})">
                                    <i class="fas fa-vial me-1"></i> Verificar
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-warning" onclick="resolveBrokenGame({{ (int)$game->id }})">
                                    <i class="fas fa-check-circle me-1"></i> Resolver
                                </button>
                                @if($game->trashed())
                                    <form method="POST" action="{{ route('admin.broken-links.restore', $game->id) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm btn-outline-success" type="submit">
                                            <i class="fas fa-undo me-1"></i> Restaurar
                                        </button>
                                    </form>
                                @endif
                                @if($game->user_id)
                                    <a href="{{ route('admin.users.show', ['id' => $game->user_id, 'section' => 'games']) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-user me-1"></i> Dono
                                    </a>
                                @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Nenhum registro encontrado.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body border-top">
                {{ $games->links() }}
            </div>
        </div>
    </div>

    <script>
        function buildVerifyPfs0Url(gameId) {
            return `{{ url('/admin/broken-links') }}/${gameId}/verify-pfs0`;
        }

        function buildResolveUrl(gameId) {
            return `{{ url('/admin/broken-links') }}/${gameId}/resolve`;
        }

        async function verifyBrokenGamePfs0(gameId) {
            try {
                const response = await fetch(buildVerifyPfs0Url(gameId), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    toastr.error(data.message || 'Falha ao verificar PFS0.');
                    return;
                }

                if (data.available) {
                    toastr.success(data.message || 'PFS0 disponível.');
                } else {
                    toastr.warning((data.message || 'Arquivo ainda indisponível.') + (data.reason ? ` (reason: ${data.reason})` : ''));
                }
            } catch (e) {
                toastr.error('Erro de conexão ao verificar PFS0.');
            }
        }

        async function resolveBrokenGame(gameId) {
            if (window.Swal && typeof window.Swal.fire === 'function') {
                const result = await window.Swal.fire({
                    title: 'Resolver este broken link?',
                    text: 'Isso fecha os reports abertos e restaura o jogo se estiver soft deleted.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sim, resolver',
                    cancelButtonText: 'Cancelar'
                });
                if (!result.isConfirmed) return;
            } else if (!confirm('Resolver este broken link agora?')) {
                return;
            }

            try {
                const response = await fetch(buildResolveUrl(gameId), {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    toastr.error(data.message || 'Falha ao resolver broken link.');
                    return;
                }

                toastr.success(data.message || 'Broken link resolvido.');
                setTimeout(() => window.location.reload(), 800);
            } catch (e) {
                toastr.error('Erro de conexão ao resolver broken link.');
            }
        }

        async function runManualBrokenReportsValidation() {
            if (!confirm('Deseja iniciar a validação em lote dos reports manuais agora?')) return;

            try {
                const response = await fetch('{{ route('admin.broken-links.validate-user-reports.run') }}', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    toastr.error(data.message || 'Falha ao iniciar validação de reports manuais.');
                    return;
                }

                toastr.success(data.message || 'Validação de reports manuais iniciada.');
                setTimeout(() => window.location.reload(), 900);
            } catch (e) {
                toastr.error('Erro de conexão ao iniciar validação em lote.');
            }
        }
    </script>
@endsection
