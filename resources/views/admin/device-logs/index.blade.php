@extends('layouts.admin')

@section('title')
    {{ __('Device Logs') }}
@endsection

@section('breadcrumb')
    {{ __('Admin') }} / {{ __('Device Logs') }}
@endsection

@section('content')
    <style>
        .device-logs-page code,
        .device-logs-page .table td,
        .device-logs-page .table th {
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .device-logs-page .table td {
            vertical-align: top;
        }

        .device-logs-page .mobile-log-card {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: 0.75rem;
            padding: 0.75rem;
            background: #fff;
        }

        @media (max-width: 768px) {
            .device-logs-page .card-body {
                padding: 0.875rem;
            }

            .device-logs-page .btn {
                white-space: normal;
            }
        }
    </style>

    <div class="device-logs-page">
    @php
        $levelBadgeClass = function (?string $level): string {
            return match (strtolower((string) $level)) {
                'fatal' => 'bg-dark',
                'error' => 'bg-danger',
                'warn' => 'bg-warning text-dark',
                'info' => 'bg-info text-dark',
                'debug' => 'bg-secondary',
                'trace' => 'bg-light text-dark border',
                default => 'bg-light text-dark border',
            };
        };

        $groupedByDay = $sessionGroups->getCollection()->groupBy('report_date');
        $latestLogId = (int) ($sessionGroups->getCollection()->max('latest_log_id') ?? 0);
    @endphp

    <div class="card border-0 shadow-sm mb-3" style="border-radius:18px;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h4 class="mb-1 fw-bold">{{ __('Device Logs') }}</h4>
                <p class="text-muted mb-0">{{ __('Logs completos para depuração remota em builds beta, agrupados por dia e sessão.') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="badge bg-light text-dark border">{{ number_format((int) ($reportTotals['logs'] ?? 0), 0, ',', '.') }} logs</span>
                <span class="badge bg-light text-dark border">{{ number_format((int) ($reportTotals['sessions'] ?? 0), 0, ',', '.') }} sessões</span>
                <span class="badge bg-light text-dark border">{{ number_format((int) ($reportTotals['devices'] ?? 0), 0, ',', '.') }} devices</span>
                <span class="badge bg-light text-dark border">{{ number_format((int) ($reportTotals['users'] ?? 0), 0, ',', '.') }} usuários</span>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3" style="border-radius:18px;">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.device-logs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Device ID</label>
                    <input type="text" class="form-control" name="device_id" value="{{ request('device_id') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sessão</label>
                    <input type="text" class="form-control" name="session_id" value="{{ request('session_id') }}" placeholder="ex: beta-2026-04-23-a">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Usuário (e-mail)</label>
                    <input type="text" class="form-control" name="user_email" value="{{ request('user_email') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Level</label>
                    <select class="form-select" name="level">
                        <option value="">Todos</option>
                        @foreach($levels as $level)
                            <option value="{{ $level }}" @selected(request('level') === $level)>{{ strtoupper((string) $level) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Source</label>
                    <select class="form-select" name="source">
                        <option value="">Todas</option>
                        @foreach($sources as $source)
                            <option value="{{ $source }}" @selected(request('source') === $source)>{{ $source }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">App Version</label>
                    <select class="form-select" name="app_version">
                        <option value="">Todas</option>
                        @foreach($versions as $version)
                            <option value="{{ $version }}" @selected(request('app_version') === (string) $version)>{{ $version }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Texto contém</label>
                    <input type="text" class="form-control" name="text" value="{{ request('text') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">De</label>
                    <input type="date" class="form-control" name="from" value="{{ request('from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Até</label>
                    <input type="date" class="form-control" name="to" value="{{ request('to') }}">
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button class="btn btn-primary" type="submit">Filtrar</button>
                    <a href="{{ route('admin.device-logs.index') }}" class="btn btn-outline-secondary">Limpar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3" style="border-radius:18px;">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h6 class="mb-0 fw-bold">Monitoramento em tempo real</h6>
                <div class="d-flex align-items-center gap-2">
                    <label class="form-check-label small text-muted" for="logs-auto-refresh">Auto-refresh (10s)</label>
                    <input id="logs-auto-refresh" class="form-check-input" type="checkbox" checked>
                    <button type="button" id="logs-refresh-now" class="btn btn-sm btn-outline-secondary">Atualizar agora</button>
                </div>
            </div>
            <div class="small text-muted mb-2" id="logs-realtime-meta">Aguardando primeira leitura...</div>
            <div id="logs-realtime-summary" class="d-flex flex-wrap gap-2 mb-2"></div>
            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Dia</th>
                            <th>Sessão</th>
                            <th>Device</th>
                            <th>Usuário</th>
                            <th>Qtd logs</th>
                            <th>Último evento</th>
                            <th>Prévia</th>
                        </tr>
                    </thead>
                    <tbody id="logs-realtime-rows">
                        <tr>
                            <td colspan="7" class="text-muted">Sem dados ainda.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="d-md-none small text-muted">
                A tabela de monitoramento em tempo real está disponível na versão desktop.
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:18px;">
        <div class="card-body">
            <h5 class="mb-3 fw-bold">Sessões por dia</h5>

            @if($groupedByDay->isEmpty())
                <div class="alert alert-light border">Nenhum log encontrado no recorte atual.</div>
            @else
                @foreach($groupedByDay as $day => $rows)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 fw-bold">{{ \Illuminate\Support\Carbon::parse($day)->format('d/m/Y') }}</h6>
                            <span class="small text-muted">{{ number_format($rows->sum('log_count'), 0, ',', '.') }} logs / {{ $rows->count() }} sessões</span>
                        </div>

                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Sessão</th>
                                        <th>Device</th>
                                        <th>Usuário</th>
                                        <th>Range</th>
                                        <th>Qtd</th>
                                        <th>Último log</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $row)
                                        @php
                                            $latest = $row->latest_log;
                                            $sessionQuery = [
                                                'day' => $row->report_date,
                                                'device_id' => $row->device_id,
                                                'grouped_user_id' => $row->grouped_user_id === 0 ? 'guest' : $row->grouped_user_id,
                                                'session_id' => $row->session_id !== '' ? $row->session_id : '__empty__',
                                            ];
                                        @endphp
                                        <tr>
                                            <td><code>{{ $row->session_id !== '' ? $row->session_id : 'sem_sessao' }}</code></td>
                                            <td><code>{{ $row->device_id }}</code></td>
                                            <td>{{ $row->user?->email ?? '-' }}</td>
                                            <td class="small text-muted">
                                                {{ optional(\Illuminate\Support\Carbon::parse($row->first_occurred_at))->format('H:i:s') }}
                                                -
                                                {{ optional(\Illuminate\Support\Carbon::parse($row->last_occurred_at))->format('H:i:s') }}
                                            </td>
                                            <td>{{ number_format((int) $row->log_count, 0, ',', '.') }}</td>
                                            <td>
                                                @if($latest)
                                                    <span class="badge {{ $levelBadgeClass($latest->level) }}">{{ strtoupper((string) $latest->level) }}</span>
                                                    <span class="small text-muted">{{ \Illuminate\Support\Str::limit((string) $latest->message, 100) }}</span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('admin.device-logs.show', array_merge(['id' => $row->latest_log_id], $sessionQuery)) }}" class="btn btn-sm btn-outline-primary">Abrir sessão</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="d-md-none">
                            @foreach($rows as $row)
                                @php
                                    $latest = $row->latest_log;
                                    $sessionQuery = [
                                        'day' => $row->report_date,
                                        'device_id' => $row->device_id,
                                        'grouped_user_id' => $row->grouped_user_id === 0 ? 'guest' : $row->grouped_user_id,
                                        'session_id' => $row->session_id !== '' ? $row->session_id : '__empty__',
                                    ];
                                @endphp
                                <div class="mobile-log-card mb-2">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <code>{{ $row->session_id !== '' ? $row->session_id : 'sem_sessao' }}</code>
                                        <span class="badge bg-light text-dark border">{{ number_format((int) $row->log_count, 0, ',', '.') }} logs</span>
                                    </div>
                                    <div class="small mb-1">Device: <code>{{ $row->device_id }}</code></div>
                                    <div class="small mb-1">Usuário: {{ $row->user?->email ?? '-' }}</div>
                                    <div class="small text-muted mb-2">
                                        {{ optional(\Illuminate\Support\Carbon::parse($row->first_occurred_at))->format('H:i:s') }}
                                        -
                                        {{ optional(\Illuminate\Support\Carbon::parse($row->last_occurred_at))->format('H:i:s') }}
                                    </div>
                                    @if($latest)
                                        <div class="small mb-2">
                                            <span class="badge {{ $levelBadgeClass($latest->level) }}">{{ strtoupper((string) $latest->level) }}</span>
                                            {{ \Illuminate\Support\Str::limit((string) $latest->message, 100) }}
                                        </div>
                                    @endif
                                    <a href="{{ route('admin.device-logs.show', array_merge(['id' => $row->latest_log_id], $sessionQuery)) }}" class="btn btn-sm btn-outline-primary w-100">Abrir sessão</a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif

            <div class="d-flex justify-content-end mt-2">
                {{ $sessionGroups->links() }}
            </div>
        </div>
    </div>
    </div>

    <script>
        (function () {
            const realtimeUrl = @json(route('admin.device-logs.realtime'));
            const query = new URLSearchParams(window.location.search);
            const autoRefreshToggle = document.getElementById('logs-auto-refresh');
            const refreshNowButton = document.getElementById('logs-refresh-now');
            const metaNode = document.getElementById('logs-realtime-meta');
            const summaryNode = document.getElementById('logs-realtime-summary');
            const rowsNode = document.getElementById('logs-realtime-rows');

            let latestId = Number(@json($latestLogId));

            function escapeHtml(value) {
                return String(value || '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function renderSummary(snapshot) {
                const cards = [
                    `${snapshot.summary?.logs_last_5m ?? 0} logs nos últimos 5 min`,
                    `${snapshot.summary?.active_sessions_15m ?? 0} sessões ativas (15 min)`,
                    `${snapshot.new_count ?? 0} novos desde a última leitura`
                ];

                summaryNode.innerHTML = cards
                    .map((text) => `<span class="badge bg-light text-dark border">${escapeHtml(text)}</span>`)
                    .join('');
            }

            function buildSessionLink(session) {
                const params = new URLSearchParams(window.location.search);
                params.set('day', session.report_date || '');
                params.set('device_id', session.device_id || '');
                params.set('grouped_user_id', String(session.grouped_user_id || 0) === '0' ? 'guest' : String(session.grouped_user_id || ''));
                params.set('session_id', (session.session_id || '') !== '' ? String(session.session_id) : '__empty__');
                return `{{ url('/admin/device-logs') }}/${session.latest_log_id}?${params.toString()}`;
            }

            function renderRows(snapshot) {
                const sessions = Array.isArray(snapshot.sessions) ? snapshot.sessions : [];
                if (!sessions.length) {
                    rowsNode.innerHTML = '<tr><td colspan="7" class="text-muted">Sem dados recentes.</td></tr>';
                    return;
                }

                rowsNode.innerHTML = sessions.map((session) => {
                    const sessionValue = (session.session_id || '') !== '' ? session.session_id : 'sem_sessao';
                    return `<tr>
                        <td>${escapeHtml(session.report_date || '-')}</td>
                        <td><code>${escapeHtml(sessionValue)}</code></td>
                        <td><code>${escapeHtml(session.device_id || '-')}</code></td>
                        <td>${escapeHtml(session.user_email || '-')}</td>
                        <td>${Number(session.log_count || 0).toLocaleString('pt-BR')}</td>
                        <td>${escapeHtml(session.last_occurred_at || '-')}</td>
                        <td><a href="${escapeHtml(buildSessionLink(session))}" class="btn btn-sm btn-outline-primary">Abrir</a></td>
                    </tr>`;
                }).join('');
            }

            async function pollRealtime() {
                const params = new URLSearchParams(query);
                params.delete('page');
                params.set('since_id', String(latestId));

                const response = await fetch(`${realtimeUrl}?${params.toString()}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const snapshot = await response.json();
                if (!snapshot || snapshot.ok !== true) {
                    throw new Error('Resposta inválida.');
                }

                metaNode.textContent = `Última atualização: ${snapshot.server_time || '-'} | Latest ID: ${snapshot.newest_id || 0}`;
                renderSummary(snapshot);
                renderRows(snapshot);

                const hasNew = Number(snapshot.new_count || 0) > 0;
                latestId = Math.max(latestId, Number(snapshot.newest_id || 0));

                if (hasNew && autoRefreshToggle && autoRefreshToggle.checked) {
                    window.location.reload();
                }
            }

            refreshNowButton?.addEventListener('click', function () {
                pollRealtime().catch(function (error) {
                    metaNode.textContent = `Erro ao atualizar: ${error.message}`;
                });
            });

            pollRealtime().catch(function (error) {
                metaNode.textContent = `Erro ao atualizar: ${error.message}`;
            });

            setInterval(function () {
                if (!autoRefreshToggle || autoRefreshToggle.checked) {
                    pollRealtime().catch(function (error) {
                        metaNode.textContent = `Erro ao atualizar: ${error.message}`;
                    });
                }
            }, 10000);
        })();
    </script>
@endsection
