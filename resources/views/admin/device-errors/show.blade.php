@extends('layouts.admin')

@section('title')
    {{ __('Detalhes do Device Error') }}
@endsection

@section('breadcrumb')
    {{ __('Admin') }} / <a href="{{ route('admin.device-errors.index') }}">{{ __('Device Errors') }}</a> / #{{ $deviceError->id }}
@endsection

@section('content')
    @php
        $severityClass = match (strtolower((string) $deviceError->severity)) {
            'fatal' => 'bg-dark',
            'error' => 'bg-danger',
            'warn' => 'bg-warning text-dark',
            'info' => 'bg-info text-dark',
            'debug' => 'bg-secondary',
            default => 'bg-light text-dark',
        };
    @endphp

    <style>
        .device-error-show-hero,
        .device-error-show-card {
            border-radius: 20px;
        }

        .device-error-show-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: .9rem;
        }

        .device-error-show-item {
            border: 1px solid #edf1f7;
            border-radius: 16px;
            padding: .95rem 1rem;
            background: #fff;
        }

        .device-error-show-item dt {
            margin-bottom: .35rem;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
        }

        .device-error-show-item dd {
            margin: 0;
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }
    </style>

    <div class="card border-0 shadow-sm mb-4 device-error-show-hero">
        <div class="card-body d-flex flex-wrap justify-content-between gap-3 align-items-start">
            <div>
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                    <span class="badge {{ $severityClass }}">{{ strtoupper((string) $deviceError->severity) }}</span>
                    <span class="badge bg-light text-dark">{{ $deviceError->source ?: '-' }}</span>
                    <span class="badge bg-light text-dark">Code: {{ $deviceError->code ?: '-' }}</span>
                </div>
                <h4 class="mb-1 fw-bold">#{{ $deviceError->id }} - {{ $deviceError->message }}</h4>
                <div class="text-muted small">{{ optional($deviceError->reported_at ?? $deviceError->created_at)->format('d/m/Y H:i:s') }}</div>
            </div>
            <a href="{{ route('admin.device-errors.index') }}" class="btn btn-outline-secondary">{{ __('Voltar') }}</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4 device-error-show-card">
        <div class="card-body">
            <h5 class="fw-bold mb-3">{{ __('Identificação e ambiente') }}</h5>
            <div class="device-error-show-grid">
                <dl class="device-error-show-item">
                    <dt>{{ __('Usuário') }}</dt>
                    <dd>{{ $deviceError->user?->email ?? '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Device ID</dt>
                    <dd><code>{{ $deviceError->device_id }}</code></dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>App Version</dt>
                    <dd>{{ $deviceError->app_version ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Telemetry Version</dt>
                    <dd>{{ $deviceError->telemetry_version ?? '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Sysmodule Version</dt>
                    <dd>{{ $deviceError->sysmodule_version ?? '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Program ID</dt>
                    <dd>{{ $deviceError->program_id ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Firmware / HOS</dt>
                    <dd>{{ $deviceError->firmware_version ?: '-' }} / {{ $deviceError->hos_version ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>CFW / Atmosphere</dt>
                    <dd>{{ $deviceError->cfw ?: '-' }} {{ $deviceError->cfw_version ?: '' }} {{ $deviceError->atmosphere_version ?: '' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>{{ __('Modelo') }}</dt>
                    <dd>{{ $deviceError->console_model ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Network</dt>
                    <dd>
                        {{ $deviceError->network_type ?: '-' }}
                        @if(!is_null($deviceError->network_connected))
                            / {{ $deviceError->network_connected ? 'Sim' : 'Não' }}
                        @endif
                        @if(!is_null($deviceError->wifi_percent))
                            / {{ $deviceError->wifi_percent }}%
                        @endif
                    </dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Applet Mode</dt>
                    <dd>{{ is_null($deviceError->applet_mode) ? '-' : ($deviceError->applet_mode ? 'Sim' : 'Não') }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>Current IP</dt>
                    <dd>{{ $deviceError->current_ip ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>IP</dt>
                    <dd>{{ $deviceError->ip_address ?: '-' }}</dd>
                </dl>
                <dl class="device-error-show-item">
                    <dt>User-Agent</dt>
                    <dd>{{ $deviceError->user_agent ?: '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm device-error-show-card">
        <div class="card-body">
            <h5 class="fw-bold mb-3">{{ __('Contexto (JSON)') }}</h5>
            <pre class="mb-0 p-3 rounded border small bg-light" style="white-space: pre-wrap;">{{ json_encode($deviceError->context ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>
    </div>
@endsection
