@extends('layouts.admin')

@section('title')
    {{ __('Painel de Controle Admin') }}
@endsection

@section('breadcrumb')
    Painel Admin
@endsection

@section('content')
    @php
        $adminViewer = auth()->user();
        $canGovernanceView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'governance');
        $canFinanceView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'finance');
        $canSupportView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'support');
        $canCatalogView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'catalog');
        $canCatalogManage = $canCatalogView;
        $canInfraView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'infra');
        $canUserOpsView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'user_ops');
        $canCommercialView = \App\Support\AdminGovernance::canAccessDomain($adminViewer, 'commercial');
        $monthRaised = (float) ($businessSnapshot['current_month_revenue'] ?? 0);
        $monthGoal = (float) ($businessSnapshot['current_goal'] ?? 0);
        $monthGap = round($monthGoal - $monthRaised, 2);
        $isAboveGoal = $monthGap <= 0;
        $chartMax = max(
            1,
            (float) collect($financeMonths ?? [])->max(fn ($item) => max((float) ($item['raised'] ?? 0), (float) ($item['goal'] ?? 0)))
        );
        $funnelSteps = [
            ['label' => 'Base', 'value' => (int) ($stats['users'] ?? 0), 'pct' => 100, 'class' => 'slate'],
            ['label' => 'Doadores', 'value' => (int) ($businessSnapshot['total_donors'] ?? 0), 'pct' => (float) ($businessSnapshot['donor_conversion_pct'] ?? 0), 'class' => 'blue'],
            ['label' => 'Premium 12m', 'value' => (int) ($businessSnapshot['premium_eligible_users'] ?? 0), 'pct' => (float) ($businessSnapshot['premium_conversion_pct'] ?? 0), 'class' => 'green'],
        ];
        $healthCards = [
            ['label' => 'Storage link', 'ok' => (bool) ($health['storage_link'] ?? false)],
            ['label' => 'Google auth', 'ok' => (bool) ($health['env_gdrive'] ?? false)],
            ['label' => 'OneDrive auth', 'ok' => (bool) ($health['env_onedrive'] ?? false)],
            ['label' => 'Debug', 'ok' => !(bool) ($health['debug_mode'] ?? false), 'ok_label' => 'Seguro', 'bad_label' => 'Ligado'],
        ];
        $backupStatusState = (string) ($backupStatus['status'] ?? 'unknown');
        $backupStatusOk = $backupStatusState === 'ok';
        $backupUpdatedAt = filled($backupStatus['updated_at'] ?? null) ? \Illuminate\Support\Carbon::parse($backupStatus['updated_at']) : null;
        $backupDriveOk = (bool) ($backupDriveState['ok'] ?? false);
    @endphp

    <style>
        .erp-shell {
            --erp-bg: linear-gradient(180deg, #f4f7fb 0%, #eef3f8 100%);
            --erp-card: #ffffff;
            --erp-ink: #0f172a;
            --erp-muted: #64748b;
            --erp-line: #dbe4ee;
            --erp-blue: #1d4ed8;
            --erp-cyan: #0f766e;
            --erp-green: #15803d;
            --erp-gold: #b45309;
            --erp-red: #b91c1c;
            --erp-slate: #334155;
            background: var(--erp-bg);
            border-radius: 26px;
            padding: 1.2rem;
            border: 1px solid #e2e8f0;
            box-shadow: 0 24px 60px rgba(15, 23, 42, .08);
        }

        .erp-headline {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1.25rem;
            border-radius: 22px;
            background:
                radial-gradient(circle at top left, rgba(29, 78, 216, .14), transparent 38%),
                radial-gradient(circle at bottom right, rgba(21, 128, 61, .10), transparent 34%),
                #fff;
            border: 1px solid rgba(148, 163, 184, .18);
        }

        .erp-eyebrow {
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .12em;
            color: var(--erp-muted);
            font-weight: 800;
        }

        .erp-title {
            font-size: clamp(1.55rem, 2vw, 2.25rem);
            line-height: 1.05;
            font-weight: 900;
            color: var(--erp-ink);
            margin: .35rem 0 .55rem;
        }

        .erp-subtitle {
            max-width: 800px;
            color: var(--erp-muted);
            margin: 0;
        }

        .erp-pill-row {
            display: flex;
            gap: .65rem;
            flex-wrap: wrap;
            align-items: flex-start;
        }

        .erp-pill {
            min-width: 145px;
            padding: .8rem .95rem;
            border-radius: 18px;
            background: #fff;
            border: 1px solid var(--erp-line);
        }

        .erp-pill .label {
            display: block;
            color: var(--erp-muted);
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
        }

        .erp-pill .value {
            display: block;
            margin-top: .25rem;
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--erp-ink);
        }

        .erp-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .erp-card {
            grid-column: span 12;
            background: var(--erp-card);
            border: 1px solid var(--erp-line);
            border-radius: 22px;
            padding: 1rem;
            box-shadow: 0 10px 26px rgba(15, 23, 42, .05);
        }

        .erp-card h3,
        .erp-card h4,
        .erp-card h5,
        .erp-card p {
            margin-top: 0;
        }

        .erp-card-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .erp-card-title {
            font-size: 1.05rem;
            font-weight: 900;
            color: var(--erp-ink);
            margin-bottom: .15rem;
        }

        .erp-card-note {
            color: var(--erp-muted);
            font-size: .88rem;
            margin: 0;
        }

        .erp-kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: .8rem;
        }

        .erp-kpi {
            padding: .95rem;
            border-radius: 18px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .erp-kpi .label {
            color: var(--erp-muted);
            font-size: .73rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
            display: block;
        }

        .erp-kpi .value {
            display: block;
            margin-top: .3rem;
            font-size: 1.35rem;
            line-height: 1.1;
            font-weight: 900;
            color: var(--erp-ink);
        }

        .erp-kpi .meta {
            display: block;
            margin-top: .35rem;
            font-size: .82rem;
            color: var(--erp-muted);
        }

        .erp-progress {
            height: 10px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .erp-progress > span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #1d4ed8, #0f766e);
        }

        .erp-chart {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(72px, 1fr));
            gap: .9rem;
            align-items: end;
            min-height: 250px;
        }

        .erp-chart-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: .35rem;
        }

        .erp-chart-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .55rem;
        }

        .erp-chart-bars {
            width: 100%;
            min-height: 190px;
            display: flex;
            align-items: end;
            justify-content: center;
            gap: .35rem;
        }

        .erp-bar {
            width: 18px;
            border-radius: 999px 999px 6px 6px;
            min-height: 8px;
        }

        .erp-bar.goal {
            background: rgba(51, 65, 85, .22);
        }

        .erp-bar.raised {
            background: linear-gradient(180deg, #2563eb, #0f766e);
        }

        .erp-chart-label {
            font-size: .78rem;
            font-weight: 700;
            color: var(--erp-muted);
        }

        .erp-chart-value {
            font-size: .74rem;
            color: var(--erp-muted);
            text-align: center;
        }

        .erp-funnel {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .8rem;
        }

        .erp-stage {
            padding: 1rem;
            border-radius: 20px;
            color: #fff;
        }

        .erp-stage.slate { background: linear-gradient(135deg, #334155, #1e293b); }
        .erp-stage.blue { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
        .erp-stage.green { background: linear-gradient(135deg, #16a34a, #15803d); }

        .erp-stage .label {
            display: block;
            font-size: .76rem;
            text-transform: uppercase;
            letter-spacing: .09em;
            opacity: .82;
        }

        .erp-stage .value {
            display: block;
            font-size: 1.7rem;
            font-weight: 900;
            line-height: 1.05;
            margin-top: .35rem;
        }

        .erp-stage .meta {
            display: block;
            margin-top: .4rem;
            font-size: .86rem;
            opacity: .86;
        }

        .erp-board {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .8rem;
        }

        .erp-cell {
            padding: .95rem;
            border-radius: 18px;
            border: 1px solid var(--erp-line);
            background: #fff;
        }

        .erp-cell .topline {
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: .35rem;
            color: var(--erp-muted);
            font-size: .82rem;
            font-weight: 700;
        }

        .erp-cell strong {
            font-size: 1.1rem;
            color: var(--erp-ink);
        }

        .erp-status-list {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
        }

        .erp-status {
            padding: .9rem;
            border-radius: 18px;
            border: 1px solid var(--erp-line);
            background: #f8fafc;
        }

        .erp-status .dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: .5rem;
        }

        .erp-status.ok .dot { background: #16a34a; }
        .erp-status.bad .dot { background: #dc2626; }

        .erp-backup-meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
            margin-top: 1rem;
        }

        .erp-backup-box {
            padding: .85rem;
            border-radius: 16px;
            border: 1px solid var(--erp-line);
            background: #fff;
        }

        .erp-backup-box .label {
            display: block;
            color: var(--erp-muted);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
        }

        .erp-backup-box .value {
            display: block;
            margin-top: .25rem;
            color: var(--erp-ink);
            font-weight: 800;
            word-break: break-word;
        }

        .erp-nav-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .9rem;
        }

        .erp-nav-group {
            border: 1px solid var(--erp-line);
            border-radius: 20px;
            padding: 1rem;
            background: #f8fafc;
        }

        .erp-nav-group h5 {
            font-size: .98rem;
            font-weight: 900;
            color: var(--erp-ink);
            margin-bottom: .8rem;
        }

        .erp-nav-list {
            display: flex;
            flex-direction: column;
            gap: .55rem;
        }

        .erp-nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .8rem .9rem;
            border-radius: 16px;
            border: 1px solid #dbe4ee;
            background: #fff;
            color: var(--erp-ink);
            text-decoration: none;
            font-weight: 700;
        }

        .erp-nav-item:hover {
            border-color: #93c5fd;
            color: var(--erp-blue);
        }

        .erp-alert {
            padding: .95rem 1rem;
            border-radius: 18px;
            border: 1px solid #fcd34d;
            background: #fffbea;
            color: #854d0e;
        }

        .erp-actions {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .75rem;
        }

        .erp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .55rem;
            min-height: 46px;
            padding: .8rem 1rem;
            border-radius: 15px;
            font-weight: 800;
            text-decoration: none;
        }

        .erp-btn.erp-primary { background: #0f172a; color: #fff; }
        .erp-btn.erp-secondary { background: #fff; color: var(--erp-ink); border: 1px solid var(--erp-line); }
        .erp-btn.erp-warning { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .erp-btn.erp-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .erp-btn.erp-info { background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; }

        .erp-ops-grid {
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            gap: 1rem;
        }

        .erp-job-actions {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .75rem;
        }

        .erp-job-btn {
            width: 100%;
            text-align: left;
            justify-content: flex-start;
        }

        .erp-job-btn small {
            display: block;
            font-size: .74rem;
            font-weight: 600;
            opacity: .8;
        }

        .erp-job-panel {
            border-radius: 20px;
            border: 1px solid var(--erp-line);
            background: linear-gradient(180deg, #fbfdff 0%, #f4f8fc 100%);
            padding: 1rem;
        }

        .erp-job-topline {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: .85rem;
        }

        .erp-job-label {
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: var(--erp-muted);
            font-weight: 800;
        }

        .erp-job-title {
            font-size: 1.05rem;
            font-weight: 900;
            color: var(--erp-ink);
            margin: .2rem 0 0;
        }

        .erp-job-percent {
            font-size: 1.7rem;
            line-height: 1;
            font-weight: 900;
            color: var(--erp-blue);
            white-space: nowrap;
        }

        .erp-job-meta {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .65rem;
            margin-top: .85rem;
        }

        .erp-job-stat {
            padding: .75rem;
            border-radius: 16px;
            background: #fff;
            border: 1px solid #e2e8f0;
        }

        .erp-job-stat .label {
            display: block;
            color: var(--erp-muted);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
        }

        .erp-job-stat .value {
            display: block;
            margin-top: .2rem;
            font-size: 1.02rem;
            font-weight: 900;
            color: var(--erp-ink);
        }

        .erp-job-current {
            margin-top: .85rem;
            padding: .85rem .95rem;
            border-radius: 16px;
            background: #fff;
            border: 1px solid #e2e8f0;
        }

        .erp-job-current .label {
            display: block;
            color: var(--erp-muted);
            font-size: .7rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 700;
            margin-bottom: .25rem;
        }

        .erp-job-current .value {
            display: block;
            color: var(--erp-ink);
            font-weight: 800;
            word-break: break-word;
        }

        .erp-job-log {
            margin-top: .85rem;
            border-radius: 16px;
            background: #0f172a;
            color: #dbeafe;
            padding: .9rem;
            min-height: 180px;
        }

        .erp-job-log-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: center;
            margin-bottom: .65rem;
        }

        .erp-job-log-head strong {
            color: #fff;
        }

        .erp-job-log-list {
            display: flex;
            flex-direction: column;
            gap: .45rem;
            max-height: 220px;
            overflow-y: auto;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, Liberation Mono, monospace;
            font-size: .8rem;
        }

        .erp-job-log-item.is-error {
            color: #fca5a5;
        }

        @media (max-width: 1399.98px) {
            .erp-kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .erp-nav-grid { grid-template-columns: 1fr; }
            .erp-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .erp-ops-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 991.98px) {
            .erp-funnel,
            .erp-board,
            .erp-status-list,
            .erp-backup-meta,
            .erp-actions,
            .erp-job-actions,
            .erp-job-meta { grid-template-columns: 1fr; }
            .erp-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 767.98px) {
            .erp-shell { padding: .8rem; }
            .erp-grid {
                grid-template-columns: 1fr;
                gap: .85rem;
            }
            .erp-grid > .erp-card,
            .erp-grid > section.erp-card,
            .erp-grid > div.erp-card {
                grid-column: 1 / -1 !important;
                width: 100%;
                min-width: 0;
            }
            .erp-headline {
                display: block;
                padding: .95rem;
                border-radius: 18px;
            }
            .erp-pill-row {
                display: grid;
                grid-template-columns: 1fr;
                margin-top: .8rem;
            }
            .erp-title {
                font-size: 1.35rem;
            }
            .erp-subtitle,
            .erp-card-note,
            .erp-kpi .meta,
            .erp-stage .meta,
            .erp-chart-value {
                font-size: .8rem;
            }
            .erp-kpi-grid { grid-template-columns: 1fr; }
            .erp-chart {
                display: flex;
                gap: .65rem;
                min-width: max-content;
                min-height: 210px;
            }
            .erp-chart-col {
                min-width: 76px;
            }
            .erp-chart-bars {
                min-height: 140px;
            }
            .erp-pill { width: 100%; }
            .erp-funnel,
            .erp-board,
            .erp-status-list,
            .erp-actions,
            .erp-nav-grid,
            .erp-job-actions,
            .erp-job-meta,
            .erp-ops-grid {
                grid-template-columns: 1fr;
            }
            .erp-cell {
                padding: .8rem;
            }
            .erp-nav-item {
                padding: .75rem .8rem;
                font-size: .9rem;
            }
            .erp-btn {
                width: 100%;
            }
        }
    </style>

    <div class="erp-shell">
        <section class="erp-headline">
            <div>
                <div class="erp-eyebrow">Governanca Comunitaria</div>
                <h1 class="erp-title">Painel Admin estilo ERP para sustentar crescimento, doacoes e premium de baixo ticket</h1>
                <p class="erp-subtitle">
                    O foco aqui e gerir um produto comunitario que resolve dor de forma gratuita, converte parte da base para automacao premium anual barata e precisa de sinais fortes para estrategia, capacidade operacional e sustentabilidade.
                </p>
            </div>
            <div class="erp-pill-row">
                @if($canFinanceView)
                    <div class="erp-pill">
                        <span class="label">Receita do mes</span>
                        <span class="value">R$ {{ number_format($monthRaised, 2, ',', '.') }}</span>
                    </div>
                    <div class="erp-pill">
                        <span class="label">Meta visivel</span>
                        <span class="value">R$ {{ number_format($monthGoal, 2, ',', '.') }}</span>
                    </div>
                    <div class="erp-pill">
                        <span class="label">Gap / saldo</span>
                        <span class="value {{ $isAboveGoal ? 'text-success' : 'text-danger' }}">
                            {{ $isAboveGoal ? '+' : '-' }}R$ {{ number_format(abs($monthGap), 2, ',', '.') }}
                        </span>
                    </div>
                @else
                    <div class="erp-pill">
                        <span class="label">Domínios visíveis</span>
                        <span class="value">{{ count($adminSections) }}</span>
                    </div>
                @endif
            </div>
        </section>

        <div class="erp-grid">
            @if($canFinanceView)
            <section class="erp-card" style="grid-column: span 12;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Resumo Executivo</div>
                        <h3 class="erp-card-title">Indicadores que mostram sustentabilidade do produto</h3>
                        <p class="erp-card-note">Receita, conversao, recorrencia e cobertura premium em uma mesma leitura.</p>
                    </div>
                </div>
                <div class="erp-kpi-grid">
                    <div class="erp-kpi">
                        <span class="label">Receita total</span>
                        <span class="value">R$ {{ number_format((float) ($businessSnapshot['total_revenue'] ?? 0), 2, ',', '.') }}</span>
                        <span class="meta">Acumulado historico aprovado</span>
                    </div>
                    <div class="erp-kpi">
                        <span class="label">Receita do mes</span>
                        <span class="value">R$ {{ number_format((float) ($businessSnapshot['current_month_revenue'] ?? 0), 2, ',', '.') }}</span>
                        <span class="meta">{{ number_format((float) ($businessSnapshot['revenue_growth_pct'] ?? 0), 1, ',', '.') }}% vs mes anterior</span>
                    </div>
                    <div class="erp-kpi">
                        <span class="label">Ticket medio</span>
                        <span class="value">R$ {{ number_format((float) ($businessSnapshot['average_ticket'] ?? 0), 2, ',', '.') }}</span>
                        <span class="meta">{{ number_format((int) ($businessSnapshot['current_month_transactions'] ?? 0), 0, ',', '.') }} transacoes no mes</span>
                    </div>
                    <div class="erp-kpi">
                        <span class="label">Conversao em doador</span>
                        <span class="value">{{ number_format((float) ($businessSnapshot['donor_conversion_pct'] ?? 0), 2, ',', '.') }}%</span>
                        <span class="meta">{{ number_format((int) ($businessSnapshot['total_donors'] ?? 0), 0, ',', '.') }} doadores unicos</span>
                    </div>
                    <div class="erp-kpi">
                        <span class="label">Cobertura premium 12m</span>
                        <span class="value">{{ number_format((float) ($businessSnapshot['premium_conversion_pct'] ?? 0), 2, ',', '.') }}%</span>
                        <span class="meta">{{ number_format((int) ($businessSnapshot['premium_eligible_users'] ?? 0), 0, ',', '.') }} usuarios com R$ {{ number_format((float) ($businessSnapshot['annual_support_threshold'] ?? 0), 2, ',', '.') }}+</span>
                    </div>
                    <div class="erp-kpi">
                        <span class="label">Doadores recorrentes</span>
                        <span class="value">{{ number_format((int) ($businessSnapshot['repeat_donors'] ?? 0), 0, ',', '.') }}</span>
                        <span class="meta">Sinal de retenção economica</span>
                    </div>
                </div>
            </section>
            @endif

            @if($canFinanceView)
            <section class="erp-card" style="grid-column: span 7;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Governanca Financeira</div>
                        <h3 class="erp-card-title">Receita x meta nos ultimos meses</h3>
                        <p class="erp-card-note">Visual simples para saber se a comunidade esta cobrindo o custo operacional.</p>
                    </div>
                    <div class="text-end">
                        <div class="erp-eyebrow">Mes atual</div>
                        <div class="fw-bold">{{ number_format((float) ($businessSnapshot['current_progress_pct'] ?? 0), 1, ',', '.') }}%</div>
                    </div>
                </div>
                <div class="erp-chart-wrap">
                    <div class="erp-chart">
                        @foreach($financeMonths as $row)
                            @php
                                $goalHeight = max(8, (($row['goal'] ?? 0) / $chartMax) * 180);
                                $raisedHeight = max(8, (($row['raised'] ?? 0) / $chartMax) * 180);
                            @endphp
                            <div class="erp-chart-col">
                                <div class="erp-chart-bars">
                                    <div class="erp-bar goal" style="height: {{ $goalHeight }}px;" title="Meta"></div>
                                    <div class="erp-bar raised" style="height: {{ $raisedHeight }}px;" title="Receita"></div>
                                </div>
                                <div class="erp-chart-label">{{ $row['label'] }}</div>
                                <div class="erp-chart-value">
                                    R$ {{ number_format((float) ($row['raised'] ?? 0), 0, ',', '.') }} / {{ number_format((float) ($row['goal'] ?? 0), 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
            @endif

            @if($canFinanceView)
            <section class="erp-card" style="grid-column: span 5;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Diagnostico do Mes</div>
                        <h3 class="erp-card-title">Onde agir agora</h3>
                    </div>
                </div>
                <div class="erp-board">
                    <div class="erp-cell">
                        <div class="topline"><span>Meta atingida</span><span>{{ number_format((float) ($businessSnapshot['current_progress_pct'] ?? 0), 1, ',', '.') }}%</span></div>
                        <div class="erp-progress"><span style="width: {{ min(100, (float) ($businessSnapshot['current_progress_pct'] ?? 0)) }}%"></span></div>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Apoiadores do mes</span><span>{{ number_format((int) ($businessSnapshot['current_month_supporters'] ?? 0), 0, ',', '.') }}</span></div>
                        <strong>{{ number_format((int) ($businessSnapshot['current_month_transactions'] ?? 0), 0, ',', '.') }} compras</strong>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Saldo projetado</span><span>{{ $isAboveGoal ? 'Superavit' : 'Deficit' }}</span></div>
                        <strong class="{{ $isAboveGoal ? 'text-success' : 'text-danger' }}">R$ {{ number_format(abs((float) ($businessSnapshot['current_balance_after'] ?? 0)), 2, ',', '.') }}</strong>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Leitura de estrategia</span><span>Community -> Premium</span></div>
                        <strong>{{ number_format((int) ($businessSnapshot['premium_eligible_users'] ?? 0), 0, ',', '.') }} premium ativos por 12m</strong>
                    </div>
                </div>
                @if(!empty($donationSnapshot['carryover_note']))
                    <div class="erp-alert mt-3">{{ $donationSnapshot['carryover_note'] }}</div>
                @endif
            </section>
            @endif

            @if($canFinanceView)
            <section class="erp-card" style="grid-column: span 6;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Funil Comunitario</div>
                        <h3 class="erp-card-title">Base gratuita para apoio e premium</h3>
                        <p class="erp-card-note">Ajuda a medir se o produto gratuito esta gerando valor suficiente para monetização leve.</p>
                    </div>
                </div>
                <div class="erp-funnel">
                    @foreach($funnelSteps as $step)
                        <div class="erp-stage {{ $step['class'] }}">
                            <span class="label">{{ $step['label'] }}</span>
                            <span class="value">{{ number_format((int) $step['value'], 0, ',', '.') }}</span>
                            <span class="meta">{{ number_format((float) $step['pct'], 2, ',', '.') }}% da base</span>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif

            @if($canCatalogView || $canCommercialView || $canUserOpsView)
            <section class="erp-card" style="grid-column: span 6;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Crescimento do Produto</div>
                        <h3 class="erp-card-title">Oferta, demanda e volume operacional</h3>
                    </div>
                </div>
                <div class="erp-board">
                    @foreach($growthBoard as $growth)
                        <div class="erp-cell">
                            <div class="topline">
                                <span>{{ $growth['label'] }}</span>
                                <span>{{ number_format((float) $growth['growth_pct'], 1, ',', '.') }}%</span>
                            </div>
                            <strong>{{ number_format((int) $growth['total'], 0, ',', '.') }}</strong>
                            <div class="small text-muted mt-2">
                                24h: {{ number_format((int) $growth['last_24h'], 0, ',', '.') }}
                                <br>
                                7d: {{ number_format((int) $growth['last_7d'], 0, ',', '.') }} vs {{ number_format((int) $growth['prev_7d'], 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
            @endif

            @if($canSupportView || $canCatalogView)
            <section class="erp-card" style="grid-column: span 4;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Risco Operacional</div>
                        <h3 class="erp-card-title">Fila, integridade e suporte</h3>
                    </div>
                </div>
                <div class="erp-board">
                    <div class="erp-cell">
                        <div class="topline"><span>Jobs pendentes</span><span>Backlog</span></div>
                        <strong>{{ number_format((int) ($realtimeSnapshot['jobs_pending'] ?? 0), 0, ',', '.') }}</strong>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Links quebrados</span><span>Abertos</span></div>
                        <strong>{{ number_format((int) ($realtimeSnapshot['broken_open'] ?? 0), 0, ',', '.') }}</strong>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Device errors 24h</span><span>Suporte</span></div>
                        <strong>{{ number_format((int) ($realtimeSnapshot['device_errors_24h'] ?? 0), 0, ',', '.') }}</strong>
                    </div>
                    <div class="erp-cell">
                        <div class="topline"><span>Jogos sem metadado</span><span>Qualidade</span></div>
                        <strong>{{ number_format((int) ($stats['pending_games'] ?? 0), 0, ',', '.') }}</strong>
                    </div>
                </div>
            </section>
            @endif

            @if($canInfraView)
            <section class="erp-card" style="grid-column: span 4;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Saude de Infra</div>
                        <h3 class="erp-card-title">Status minimo de confiabilidade</h3>
                    </div>
                </div>
                <div class="erp-status-list">
                    @foreach($healthCards as $status)
                        <div class="erp-status {{ $status['ok'] ? 'ok' : 'bad' }}">
                            <div class="fw-bold mb-2"><span class="dot"></span>{{ $status['label'] }}</div>
                            <div class="small text-muted">{{ $status['ok'] ? ($status['ok_label'] ?? 'OK') : ($status['bad_label'] ?? 'Atencao') }}</div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="erp-card" style="grid-column: span 4;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Backup do Banco</div>
                        <h3 class="erp-card-title">Ultimo estado do backup automatico</h3>
                        <p class="erp-card-note">Dump local 4x ao dia com envio ao Google Drive e B2. Retenção por janela de 2 dias, com limpeza no momento de cada novo backup.</p>
                    </div>
                </div>
                <div class="erp-status {{ $backupStatusOk ? 'ok' : 'bad' }}">
                    <div class="fw-bold mb-2"><span class="dot"></span>{{ $backupStatusOk ? 'Backup operacional' : 'Backup com atencao' }}</div>
                    <div class="small text-muted">
                        {{ $backupStatus['message'] ?? 'Ainda sem execucao registrada.' }}
                    </div>
                </div>
                <div class="erp-status {{ $backupDriveOk ? 'ok' : 'bad' }}" style="margin-top:.75rem;">
                    <div class="fw-bold mb-2"><span class="dot"></span>{{ $backupDriveState['label'] ?? 'Estado do Google Drive desconhecido' }}</div>
                    <div class="small text-muted">
                        @if($backupDriveOk)
                            O próximo backup manual ou agendado já pode enviar para a pasta remota.
                        @else
                            O refresh normal é automático. Se o Google já revogou o refresh token, a única saída passa a ser nova autorização em <code>/storage/google/connect</code>.
                        @endif
                    </div>
                </div>
                <div class="erp-backup-meta">
                    <div class="erp-backup-box">
                        <span class="label">Ultima execucao</span>
                        <span class="value">{{ $backupUpdatedAt ? $backupUpdatedAt->format('d/m/Y H:i:s') : '-' }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Usuario Drive</span>
                        <span class="value">{{ $backupStatus['user_id'] ?? '4809' }}{{ filled($backupStatus['user_email'] ?? null) ? ' · ' . $backupStatus['user_email'] : '' }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Arquivo local</span>
                        <span class="value">{{ $backupStatus['local_size_human'] ?? '-' }}{{ filled($backupStatus['local_path'] ?? null) ? ' · ' . basename((string) $backupStatus['local_path']) : '' }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Upload Google</span>
                        <span class="value">{{ !empty($backupStatus['drive_uploaded']) ? 'OK' : 'Pendente / falhou' }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Upload B2</span>
                        <span class="value">{{ !empty($backupStatus['b2_uploaded']) || !empty($backupStatus['bunny_uploaded']) ? 'OK' : 'Pendente / falhou' }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Pasta remota</span>
                        <span class="value">{{ $backupStatus['drive_path'] ?? 'NPShop Backups/Database' }} · {{ $backupStatus['b2_path'] ?? ($backupStatus['bunny_path'] ?? 'database backups') }}</span>
                    </div>
                    <div class="erp-backup-box">
                        <span class="label">Retencao</span>
                        <span class="value">{{ $backupStatus['retention_days'] ?? 2 }} dias (local + Google + B2)</span>
                    </div>
                </div>
                <div class="erp-actions" style="margin-top:1rem;">
                    <form action="{{ route('admin.backups.database.run') }}" method="POST">
                        @csrf
                        <button type="submit" class="erp-btn erp-success w-100">
                            <i data-feather="hard-drive"></i> Executar agora
                        </button>
                    </form>
                    <form action="{{ route('admin.backups.database.run') }}" method="POST">
                        @csrf
                        <input type="hidden" name="skip_upload" value="1">
                        <button type="submit" class="erp-btn erp-secondary w-100">
                            <i data-feather="download-cloud"></i> Somente local
                        </button>
                    </form>
                </div>
            </section>
            @endif

            @if($canFinanceView || $canSupportView || $canUserOpsView || $canInfraView || $canCatalogManage)
            <section class="erp-card" style="grid-column: span 4;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Alavancas de Gestao</div>
                        <h3 class="erp-card-title">Acoes rapidas do negocio</h3>
                    </div>
                </div>
                <div class="erp-actions">
                    @if($canFinanceView)
                        <a href="{{ route('admin.settings') }}" class="erp-btn erp-primary">
                            <i data-feather="dollar-sign"></i> Custos e metas
                        </a>
                    @endif
                    @if($canFinanceView)
                        <a href="{{ route('admin.donors.report') }}" class="erp-btn erp-secondary">
                            <i data-feather="pie-chart"></i> Doadores
                        </a>
                    @endif
                    @if($canSupportView)
                        <a href="{{ route('admin.realtime') }}" class="erp-btn erp-secondary">
                            <i data-feather="activity"></i> Realtime
                        </a>
                    @endif
                    @if($canUserOpsView)
                        <a href="{{ route('admin.users.index') }}" class="erp-btn erp-secondary">
                            <i data-feather="users"></i> Usuarios
                        </a>
                    @endif
                    @if($canInfraView)
                        <a href="{{ route('admin.infra.storage') }}" class="erp-btn erp-success">
                            <i data-feather="server"></i> Storage & Imports
                        </a>
                    @endif
                </div>
            </section>
            @endif

            @if($canCatalogManage || $canInfraView || $canGovernanceView)
            <section class="erp-card" style="grid-column: span 12;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Operacoes por Dominio</div>
                        <h3 class="erp-card-title">Execução operacional fora do dashboard executivo</h3>
                        <p class="erp-card-note">Jobs, imports e rotinas técnicas foram movidos para áreas próprias de catálogo e infraestrutura.</p>
                    </div>
                </div>
                <div class="erp-actions">
                    @if($canCatalogManage)
                        <a href="{{ route('admin.catalog.operations') }}" class="erp-btn erp-info">
                            <i data-feather="layers"></i> Catálogo / Operações
                        </a>
                    @endif
                    @if($canInfraView)
                        <a href="{{ route('admin.infra.storage') }}" class="erp-btn erp-success">
                            <i data-feather="server"></i> Infra / Storage & Imports
                        </a>
                    @endif
                    @if($canGovernanceView)
                        <a href="{{ route('admin.maintenance.index') }}" class="erp-btn erp-warning">
                            <i data-feather="tool"></i> Governança / Manutenção
                        </a>
                    @endif
                </div>
            </section>
            @endif

            <section class="erp-card" style="grid-column: span 12;">
                <div class="erp-card-head">
                    <div>
                        <div class="erp-eyebrow">Mapa do Painel Admin</div>
                        <h3 class="erp-card-title">Todas as funcoes organizadas por dominio</h3>
                        <p class="erp-card-note">Financas agora fica sob Painel Admin, junto com operacao e infraestrutura.</p>
                    </div>
                </div>
                <div class="erp-nav-grid">
                    @foreach($adminSections as $section)
                        <div class="erp-nav-group">
                            <h5>{{ $section['title'] }}</h5>
                            <div class="erp-nav-list">
                                @foreach($section['items'] as $item)
                                    <a href="{{ route($item['route']) }}" class="erp-nav-item">
                                        <span>{{ $item['label'] }}</span>
                                        <i data-feather="{{ $item['icon'] }}"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

@endsection
