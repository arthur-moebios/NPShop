@extends('layouts.admin')

@section('title', 'Admin / Diagnóstico de Suporte / Detalhe')
@section('page-title', 'Diagnóstico Detalhado')
@section('breadcrumb', 'Admin / Suporte & Trust / Diagnóstico / Detalhe')

@section('content')
<div class="container-fluid py-3">
    <style>
        .dx-block { border-radius: 14px; }
        .dx-alert-card { border-left: 5px solid transparent; }
        .dx-alert-danger { border-left-color: #dc3545; background: #fff5f5; }
        .dx-alert-warning { border-left-color: #ffc107; background: #fffdf2; }
        .dx-alert-info { border-left-color: #0dcaf0; background: #f2fcff; }
        .dx-alert-secondary { border-left-color: #6c757d; background: #f8f9fa; }
        .dx-mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; white-space: pre-wrap; }
    </style>

    <div class="card dx-block mb-3">
        <div class="card-body d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <div class="fw-semibold">Contexto</div>
                <div class="small text-muted">Ticket: {{ $resolvedTicket?->ticket_number ?: '-' }} | Usuário: {{ $resolvedUser?->email ?: '-' }} | Devices: {{ $deviceIds->isNotEmpty() ? $deviceIds->join(', ') : '-' }}</div>
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.support.diagnostics.index', request()->query()) }}">Voltar triagem</a>
                @if($resolvedTicket)
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('admin.support.tickets.show', $resolvedTicket) }}">Abrir ticket</a>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Device Errors</div><div class="h4 mb-0">{{ $summary['device_errors'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Exceptions/Erros app</div><div class="h4 mb-0">{{ $summary['device_logs'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Laravel logs</div><div class="h4 mb-0">{{ $summary['laravel_matches'] }}</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-muted">Tickets correlatos</div><div class="h4 mb-0">{{ $summary['tickets'] }}</div></div></div></div>
    </div>

    <div class="card dx-block mb-3">
        <div class="card-header"><strong>Device Errors</strong></div>
        <div class="card-body d-grid gap-2">
            @forelse($classifiedDeviceErrors as $entry)
                @php($err = $entry['row'])
                <div class="p-2 rounded dx-alert-card dx-alert-{{ $entry['tone'] }}">
                    <div class="small"><strong>{{ strtoupper($err->severity) }}</strong> · {{ $err->code ?: '-' }} · {{ optional($err->reported_at ?: $err->created_at)->format('d/m/Y H:i:s') }}</div>
                    <div class="small text-muted">{{ $err->user?->email ?: ('#'.$err->user_id) }} · <span class="dx-mono">{{ $err->device_id }}</span></div>
                    <div>{{ $err->message }}</div>
                </div>
            @empty
                <div class="text-muted small">Sem device errors no contexto.</div>
            @endforelse
        </div>
    </div>

    <div class="card dx-block mb-3">
        <div class="card-header"><strong>Device Logs (app/sysmodule)</strong></div>
        <div class="card-body d-grid gap-2">
            @forelse($classifiedDeviceLogs as $entry)
                @php($log = $entry['row'])
                <div class="p-2 rounded dx-alert-card dx-alert-{{ $entry['tone'] }}">
                    <div class="small"><strong>{{ strtoupper($log->level) }}</strong> · {{ optional($log->occurred_at ?: $log->created_at)->format('d/m/Y H:i:s') }}</div>
                    <div class="small text-muted">{{ $log->user?->email ?: ('#'.$log->user_id) }} · <span class="dx-mono">{{ $log->device_id }}</span></div>
                    <div>{{ $log->message }}</div>
                </div>
            @empty
                <div class="text-muted small">Sem device logs no contexto.</div>
            @endforelse
        </div>
    </div>

    <div class="card dx-block mb-3">
        <div class="card-header"><strong>Laravel Logs</strong></div>
        <div class="card-body d-grid gap-2">
            @forelse($classifiedLaravelLogs as $entry)
                @php($line = $entry['row'])
                <div class="p-2 rounded dx-alert-card dx-alert-{{ $entry['tone'] }}">
                    <div class="small text-muted"><span class="dx-mono">{{ $line['file'] }}:{{ $line['line'] }}</span></div>
                    <div class="dx-mono">{{ $line['raw'] }}</div>
                </div>
            @empty
                <div class="text-muted small">Sem linhas de laravel log no contexto.</div>
            @endforelse
        </div>
    </div>

    <div class="card dx-block">
        <div class="card-header"><strong>Tickets relacionados</strong></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Ticket</th><th>Status</th><th>Assunto</th><th></th></tr></thead>
                <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td>{{ $t->ticket_number }}</td>
                        <td>{{ $t->statusLabel() }}</td>
                        <td>{{ $t->subject }}</td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.support.tickets.show', $t) }}">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">Sem tickets relacionados.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
