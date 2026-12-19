@extends('layouts.admin')

@section('title', 'Admin / Diagnóstico de Suporte')
@section('page-title', 'Diagnóstico de Suporte')
@section('breadcrumb', 'Admin / Suporte & Trust / Diagnóstico')

@section('content')
<div class="container-fluid py-3 support-dx-page">
    <style>
        .support-dx-page .dx-sticky-search { position: sticky; top: .65rem; z-index: 10; }
        .support-dx-page .dx-kpi { border-radius: 14px; }
        .support-dx-page .dx-kpi .value { font-size: 1.35rem; font-weight: 700; }
        .support-dx-page .dx-mobile-list { display: grid; gap: .75rem; }
        .support-dx-page .dx-mobile-card { border: 1px solid #e5e7eb; border-radius: 12px; padding: .8rem; background: #fff; }
        .support-dx-page .dx-mobile-title { font-size: .92rem; font-weight: 700; margin-bottom: .35rem; }
        .support-dx-page .dx-mobile-meta { font-size: .82rem; color: #6b7280; margin-bottom: .3rem; }
        .support-dx-page .dx-mobile-msg { font-size: .86rem; white-space: pre-wrap; }
        .support-dx-page .dx-chip-row { display: flex; gap: .45rem; flex-wrap: wrap; margin-top: .55rem; }
        .support-dx-page .dx-chip { border: 1px solid #d1d5db; background: #f8fafc; color: #111827; border-radius: 999px; padding: .3rem .65rem; font-size: .78rem; text-decoration: none; }
        .support-dx-page .dx-chip:hover { background: #eef2ff; border-color: #a5b4fc; color: #111827; }
        .support-dx-page code { font-size: .78rem; }
        @media (min-width: 768px) { .support-dx-page .dx-mobile-list { display: none; } }
        @media (max-width: 767.98px) { .support-dx-page .dx-desktop-table { display: none; } }
    </style>

    <div class="card mb-3 dx-sticky-search">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.support.diagnostics.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-7">
                    <label class="form-label mb-1">Busca rápida</label>
                    <input type="text" name="q" class="form-control" value="{{ $filters['q'] }}" placeholder="ERR-..., device id, exception, rota, mensagem">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1">Device ID</label>
                    <input type="text" name="device_id" class="form-control" value="{{ $filters['device_id'] }}" placeholder="0065...">
                </div>
                <div class="col-6 col-md-1">
                    <label class="form-label mb-1">Nível</label>
                    <select name="level" class="form-select">
                        <option value="">Todos</option>
                        @foreach(['debug','info','notice','warning','error','critical','alert','emergency'] as $lvl)
                            <option value="{{ $lvl }}" @selected($filters['level'] === $lvl)>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-grid"><button class="btn btn-primary">Aplicar filtro</button></div>

                @php
                    $quickChips = [
                        ['label' => 'Erro', 'q' => 'error'],
                        ['label' => 'Download', 'q' => 'download'],
                        ['label' => 'Save', 'q' => 'save'],
                        ['label' => 'Timeout', 'q' => 'timeout'],
                        ['label' => 'Exception', 'q' => 'Exception'],
                        ['label' => 'ERR-*', 'q' => 'ERR-'],
                    ];
                @endphp
                <div class="col-12"><div class="dx-chip-row">
                    @foreach($quickChips as $chip)
                        <a class="dx-chip" href="{{ route('admin.support.diagnostics.index', array_merge(request()->except(['page']), ['q' => $chip['q']])) }}">{{ $chip['label'] }}</a>
                    @endforeach
                </div></div>

                <div class="col-12">
                    <details>
                        <summary class="small fw-semibold text-primary" style="cursor:pointer;">Filtros avançados</summary>
                        <div class="row g-2 mt-1">
                            <div class="col-6 col-md-2"><input type="text" name="user_id" class="form-control" value="{{ $filters['user_id'] }}" placeholder="User ID"></div>
                            <div class="col-6 col-md-3"><input type="text" name="email" class="form-control" value="{{ $filters['email'] }}" placeholder="E-mail"></div>
                            <div class="col-6 col-md-2"><input type="text" name="ticket" class="form-control" value="{{ $filters['ticket'] }}" placeholder="SUP-.../ID"></div>
                            <div class="col-6 col-md-2"><input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] }}"></div>
                            <div class="col-6 col-md-2"><input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] }}"></div>
                            <div class="col-6 col-md-1"><input type="number" min="20" max="1000" name="limit" class="form-control" value="{{ $filters['limit'] }}" title="Limite"></div>
                            <div class="col-12 col-md-3 d-flex align-items-center">
                                <label class="form-check-label small"><input type="checkbox" class="form-check-input me-1" name="include_completed" value="1" @checked($filters['include_completed'])>Mostrar resolvidos e fechados</label>
                            </div>
                            <div class="col-12 d-flex gap-2">
                                <a href="{{ route('admin.support.diagnostics.index') }}" class="btn btn-outline-secondary btn-sm">Limpar</a>
                                <a href="{{ route('admin.support.tickets.index') }}" class="btn btn-outline-dark btn-sm">Voltar tickets</a>
                            </div>
                        </div>
                    </details>
                </div>
            </form>
            <div class="small text-muted mt-2">Usuário: {{ $resolvedUser?->id ? ($resolvedUser->id . ' - ' . $resolvedUser->email) : '-' }} | Ticket: {{ $resolvedTicket?->ticket_number ?: '-' }} | Devices: {{ $deviceIds->isNotEmpty() ? $deviceIds->join(', ') : '-' }}</div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3"><div class="card dx-kpi"><div class="card-body py-2"><div class="small text-muted">Tickets</div><div class="value">{{ $summary['tickets'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card dx-kpi"><div class="card-body py-2"><div class="small text-muted">Device Errors</div><div class="value">{{ $summary['device_errors'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card dx-kpi"><div class="card-body py-2"><div class="small text-muted">Device Logs</div><div class="value">{{ $summary['device_logs'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card dx-kpi"><div class="card-body py-2"><div class="small text-muted">Laravel Logs</div><div class="value">{{ $summary['laravel_matches'] }}</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><strong>Triagem inicial: tickets</strong></div>
        <div class="table-responsive dx-desktop-table">
            <table class="table table-sm mb-0"><thead><tr><th>Ticket</th><th>Status</th><th>Usuário</th><th>Assunto</th><th>Criado</th><th></th></tr></thead><tbody>
            @forelse($tickets as $t)
                <tr>
                    <td>{{ $t->ticket_number }}</td>
                    <td>{{ $t->statusLabel() }}</td>
                    <td>{{ $t->user?->email }}</td>
                    <td>{{ $t->subject }}</td>
                    <td>{{ optional($t->created_at)->format('d/m/Y H:i') }}</td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.support.tickets.show', $t) }}">Abrir</a>
                        <a class="btn btn-sm btn-danger" href="{{ route('admin.support.diagnostics.detail', array_merge(request()->except(['page']), ['ticket' => $t->ticket_number])) }}">Analisar</a>
                    </td>
                </tr>
            @empty <tr><td colspan="6" class="text-muted">Sem tickets no filtro.</td></tr> @endforelse
            </tbody></table>
        </div>
        <div class="card-body dx-mobile-list">
            @forelse($tickets as $t)
                <div class="dx-mobile-card">
                    <div class="dx-mobile-title">{{ $t->ticket_number }} · {{ $t->statusLabel() }}</div>
                    <div class="dx-mobile-meta">{{ $t->user?->email }} · {{ optional($t->created_at)->format('d/m/Y H:i') }}</div>
                    <div class="dx-mobile-msg">{{ $t->subject }}</div>
                    <div class="d-flex gap-2 mt-2">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.support.tickets.show', $t) }}">Abrir</a>
                        <a class="btn btn-sm btn-danger" href="{{ route('admin.support.diagnostics.detail', array_merge(request()->except(['page']), ['ticket' => $t->ticket_number])) }}">Analisar</a>
                    </div>
                </div>
            @empty <div class="text-muted small">Sem tickets no filtro.</div> @endforelse
        </div>
    </div>
</div>
@endsection
