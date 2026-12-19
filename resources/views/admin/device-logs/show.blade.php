@extends('layouts.admin')

@section('title')
    {{ __('Sessão de Device Logs') }}
@endsection

@section('breadcrumb')
    {{ __('Admin') }} / <a href="{{ route('admin.device-logs.index') }}">{{ __('Device Logs') }}</a> / {{ $day ?: '-' }} / {{ $sessionId !== '' ? $sessionId : 'sem_sessao' }}
@endsection

@section('content')
    <style>
        .device-logs-session-page code,
        .device-logs-session-page .table td,
        .device-logs-session-page .table th,
        .device-logs-session-page pre {
            overflow-wrap: anywhere;
            word-break: break-word;
        }

        .device-logs-session-page .mobile-log-card {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: 0.75rem;
            padding: 0.75rem;
            background: #fff;
        }

        @media (max-width: 768px) {
            .device-logs-session-page .card-body {
                padding: 0.875rem;
            }

            .device-logs-session-page .btn {
                white-space: normal;
            }
        }
    </style>

    <div class="device-logs-session-page">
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
    @endphp

    <div class="card border-0 shadow-sm mb-3" style="border-radius:18px;">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h4 class="mb-1 fw-bold">{{ __('Sessão de Device Logs') }}</h4>
                <div class="small text-muted">
                    Dia: <strong>{{ $day ?: '-' }}</strong>
                    | Sessão: <code>{{ $sessionId !== '' ? $sessionId : 'sem_sessao' }}</code>
                    | Device: <code>{{ $deviceId }}</code>
                    | Usuário: <strong>{{ $anchorLog->user?->email ?? '-' }}</strong>
                </div>
            </div>
            <a href="{{ route('admin.device-logs.index', request()->except('page')) }}" class="btn btn-outline-secondary">Voltar</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border-radius:18px;">
        <div class="card-body">
            @if($sessionLogs->isEmpty())
                <div class="alert alert-light border">Nenhum log encontrado para essa sessão.</div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 140px;">Horário</th>
                                <th style="width: 90px;">Level</th>
                                <th style="width: 140px;">Source</th>
                                <th>Mensagem</th>
                                <th style="width: 180px;">Contexto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sessionLogs as $log)
                                <tr>
                                    <td class="small text-muted">
                                        {{ optional($log->occurred_at ?? $log->created_at)->format('H:i:s') }}
                                        <div>#{{ $log->id }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $levelBadgeClass($log->level) }}">{{ strtoupper((string) $log->level) }}</span>
                                    </td>
                                    <td><code>{{ $log->source ?: '-' }}</code></td>
                                    <td>
                                        <pre class="mb-0 p-2 rounded border bg-light" style="white-space: pre-wrap; max-height: 320px; overflow:auto;">{{ $log->message }}</pre>
                                    </td>
                                    <td>
                                        @php $context = $log->context ?? []; @endphp
                                        @if(empty($context))
                                            <span class="text-muted small">-</span>
                                        @else
                                            <details>
                                                <summary class="small">Abrir JSON</summary>
                                                <pre class="mb-0 p-2 rounded border bg-light small" style="white-space: pre-wrap; max-height: 220px; overflow:auto;">{{ json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-md-none">
                    @foreach($sessionLogs as $log)
                        @php $context = $log->context ?? []; @endphp
                        <div class="mobile-log-card mb-2">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div class="small text-muted">
                                    {{ optional($log->occurred_at ?? $log->created_at)->format('H:i:s') }} <span>#{{ $log->id }}</span>
                                </div>
                                <span class="badge {{ $levelBadgeClass($log->level) }}">{{ strtoupper((string) $log->level) }}</span>
                            </div>
                            <div class="small mb-2">Source: <code>{{ $log->source ?: '-' }}</code></div>
                            <pre class="mb-2 p-2 rounded border bg-light small" style="white-space: pre-wrap; max-height: 220px; overflow:auto;">{{ $log->message }}</pre>
                            @if(empty($context))
                                <span class="text-muted small">Sem contexto</span>
                            @else
                                <details>
                                    <summary class="small">Abrir contexto JSON</summary>
                                    <pre class="mb-0 mt-1 p-2 rounded border bg-light small" style="white-space: pre-wrap; max-height: 220px; overflow:auto;">{{ json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="d-flex justify-content-end mt-2">
                    {{ $sessionLogs->links() }}
                </div>
            @endif
        </div>
    </div>
    </div>
@endsection
