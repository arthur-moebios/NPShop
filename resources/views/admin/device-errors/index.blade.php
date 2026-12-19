@extends('layouts.admin')

@section('title')
    {{ __('Device Errors') }}
@endsection

@section('breadcrumb')
    {{ __('Admin') }} / {{ __('Device Errors') }}
@endsection

@section('content')
    @php
        $severityClass = function (?string $severity): string {
            return match (strtolower((string) $severity)) {
                'fatal' => 'bg-dark',
                'error' => 'bg-danger',
                'warn' => 'bg-warning text-dark',
                'info' => 'bg-info text-dark',
                'debug' => 'bg-secondary',
                default => 'bg-light text-dark',
            };
        };

        $severityLabel = function (string $severity): string {
            return match ($severity) {
                'fatal' => 'Fatal',
                'error' => 'Erro',
                'warn' => 'Aviso',
                'info' => 'Info',
                'debug' => 'Debug',
                default => ucfirst($severity),
            };
        };

        $activeVersionFilter = trim((string) request('app_version', $defaultAppVersion ?? ''));
        $guidanceToneClass = function (?string $tone): string {
            return match ((string) $tone) {
                'danger' => 'alert alert-danger',
                'warning' => 'alert alert-warning',
                'info' => 'alert alert-info',
                default => 'alert alert-secondary',
            };
        };
    @endphp

    <style>
        .device-page-shell {
            display: grid;
            gap: 1.75rem;
            padding-bottom: 1rem;
        }

        .device-section-shell {
            display: grid;
            gap: 1rem;
            padding: 1.1rem;
            border-radius: 28px;
            border: 1px solid #e2e8f0;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, rgba(248, 250, 252, 0.98) 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7), 0 18px 40px rgba(15, 23, 42, 0.05);
        }

        .device-section-shell.is-analytics {
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.06), transparent 30%),
                linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        }

        .device-section-shell.is-investigation {
            background:
                radial-gradient(circle at top right, rgba(249, 115, 22, 0.05), transparent 28%),
                linear-gradient(180deg, #ffffff 0%, #fffaf5 100%);
        }

        .device-section-banner {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            padding: .25rem .2rem 0;
        }

        .device-section-kicker {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin-bottom: .45rem;
            padding: .3rem .65rem;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .device-section-banner-title {
            margin: 0;
            color: #0f172a;
            font-size: 1.1rem;
            font-weight: 800;
        }

        .device-section-banner-copy {
            margin: .25rem 0 0;
            color: #64748b;
            font-size: .9rem;
            line-height: 1.55;
            max-width: 72ch;
        }

        .device-section-banner-meta {
            color: #475569;
            font-size: .82rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .device-hero-card,
        .device-dashboard-card,
        .device-report-card,
        .device-user-card,
        .device-card {
            border-radius: 20px;
        }

        .device-hero-card {
            overflow: hidden;
            background:
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.10), transparent 32%),
                linear-gradient(135deg, #ffffff 0%, #f8fafc 58%, #eef6ff 100%);
            color: #0f172a;
            border: 1px solid #dbeafe;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
        }

        .device-hero-card .card-body {
            padding: 1.5rem;
        }

        .device-hero-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(300px, .9fr);
            gap: 1.25rem;
            align-items: start;
        }

        .device-kicker {
            display: inline-flex;
            align-items: center;
            gap: .45rem;
            margin-bottom: .9rem;
            padding: .4rem .75rem;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: .76rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .device-hero-title {
            margin: 0;
            font-size: clamp(1.5rem, 2vw, 2rem);
            line-height: 1.1;
            font-weight: 800;
            color: #0f172a;
        }

        .device-hero-copy {
            max-width: 72ch;
            margin: .85rem 0 0;
            color: #475569;
            font-size: .95rem;
            line-height: 1.65;
        }

        .device-hero-meta {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .85rem;
            margin-top: 1.25rem;
        }

        .device-hero-metric {
            padding: .95rem 1rem;
            border: 1px solid #dbeafe;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.86);
            min-width: 0;
        }

        .device-hero-metric-label {
            display: block;
            margin-bottom: .35rem;
            color: #64748b;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .device-hero-metric-value {
            color: #0f172a;
            font-size: 1.05rem;
            font-weight: 800;
            line-height: 1.2;
            word-break: break-word;
        }

        .device-hero-side {
            display: grid;
            gap: .9rem;
        }

        .device-side-card {
            border: 1px solid #dbeafe;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.88);
            padding: 1rem 1.05rem;
        }

        .device-side-title {
            font-size: .76rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #0369a1;
            margin-bottom: .65rem;
        }

        .device-side-copy {
            color: #475569;
            font-size: .9rem;
            line-height: 1.55;
            margin: 0;
        }

        .device-release-list {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .device-release-badge {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            border-radius: 999px;
            padding: .32rem .7rem;
            background: #ffffff;
            color: #0f172a;
            font-size: .78rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid #cbd5e1;
        }

        .device-release-badge.is-current {
            background: #e0f2fe;
            color: #075985;
            border-color: #7dd3fc;
        }

        .device-release-badge.is-selected {
            background: #f8fafc;
            color: #0f172a;
            border-color: #93c5fd;
            box-shadow: 0 0 0 2px rgba(147, 197, 253, 0.18);
        }

        .device-release-badge.is-current.is-selected {
            background: #f8fafc;
            color: #0f172a;
            border-color: #60a5fa;
        }

        .device-release-badge:hover,
        .device-release-badge:focus {
            color: #020617;
            background: #f8fafc;
            border-color: #94a3b8;
        }

        .device-release-badge.is-current:hover,
        .device-release-badge.is-current:focus {
            background: #bae6fd;
            color: #0c4a6e;
        }

        .device-release-badge.is-selected:hover,
        .device-release-badge.is-selected:focus {
            background: #bfdbfe;
            color: #020617;
            border-color: #60a5fa;
        }

        .device-release-badge.is-current.is-selected:hover,
        .device-release-badge.is-current.is-selected:focus {
            background: #bfdbfe;
            color: #020617;
            border-color: #60a5fa;
        }

        .device-toolbar-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) minmax(300px, .9fr);
            gap: 1.25rem;
            align-items: start;
        }

        .device-filter-panel,
        .device-sidebar-panel {
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 16px 34px rgba(15, 23, 42, 0.06);
        }

        .device-report-card,
        .device-user-card,
        .device-card {
            position: relative;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.05);
        }

        .device-report-card::before,
        .device-user-card::before,
        .device-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #38bdf8 0%, #60a5fa 45%, #cbd5e1 100%);
        }

        .device-user-card::before {
            background: linear-gradient(90deg, #fb7185 0%, #f59e0b 55%, #fde68a 100%);
        }

        .device-card::before {
            background: linear-gradient(90deg, #0ea5e9 0%, #22c55e 55%, #bfdbfe 100%);
        }

        .device-filter-panel .card-body,
        .device-sidebar-panel .card-body {
            padding: 1.35rem;
        }

        .device-panel-header {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .device-panel-title {
            margin: 0;
            color: #0f172a;
            font-size: 1.05rem;
            font-weight: 800;
        }

        .device-panel-copy {
            margin: .3rem 0 0;
            color: #64748b;
            font-size: .9rem;
            line-height: 1.55;
        }

        .device-filter-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .95rem;
        }

        .device-filter-field {
            min-width: 0;
        }

        .device-filter-field.is-wide {
            grid-column: span 2;
        }

        .device-filter-field label {
            display: block;
            margin-bottom: .45rem;
            color: #475569;
            font-size: .76rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .device-filter-field .form-control,
        .device-filter-field .form-select {
            min-height: 46px;
            border-radius: 14px;
            border-color: #cbd5e1;
            box-shadow: none;
        }

        .device-filter-field .form-control:focus,
        .device-filter-field .form-select:focus {
            border-color: #0ea5e9;
            box-shadow: 0 0 0 .2rem rgba(14, 165, 233, 0.12);
        }

        .device-inline-search {
            margin-top: .55rem;
        }

        .device-filter-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            align-items: center;
            justify-content: space-between;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .device-filter-actions-main,
        .device-filter-actions-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            align-items: center;
        }

        .device-filter-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .8rem;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: .8rem;
            font-weight: 700;
        }

        .device-sidebar-list {
            display: grid;
            gap: .9rem;
        }

        .device-sidebar-item {
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: .9rem .95rem;
            background: #fff;
        }

        .device-sidebar-label {
            display: block;
            margin-bottom: .35rem;
            color: #64748b;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }

        .device-sidebar-value {
            color: #0f172a;
            font-size: 1rem;
            font-weight: 800;
            word-break: break-word;
        }

        .device-sidebar-note {
            color: #64748b;
            font-size: .83rem;
            margin-top: .3rem;
            line-height: 1.5;
        }

        .device-analysis-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1rem;
        }

        .device-analysis-card {
            border: 1px solid #edf1f7;
            border-radius: 18px;
            padding: 1rem 1.1rem;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
        }

        .device-analysis-title {
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: .45rem;
        }

        .device-analysis-value {
            font-size: 1.2rem;
            line-height: 1.2;
            font-weight: 800;
            color: #0f172a;
            word-break: break-word;
        }

        .device-analysis-meta {
            margin-top: .45rem;
            color: #64748b;
            font-size: .84rem;
        }

        .device-release-chip {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .3rem .6rem;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 700;
            background: #eef2ff;
            color: #312e81;
        }

        .device-release-chip.is-old {
            background: #fff1f2;
            color: #9f1239;
        }

        .device-release-chip.is-current {
            background: #ecfeff;
            color: #155e75;
        }

        .device-trend-list {
            display: grid;
            gap: .85rem;
        }

        .device-trend-row {
            display: grid;
            grid-template-columns: 110px 1fr;
            gap: 1rem;
            align-items: center;
        }

        .device-trend-date {
            font-size: .85rem;
            font-weight: 700;
            color: #334155;
        }

        .device-trend-bars {
            display: grid;
            gap: .45rem;
        }

        .device-trend-bar-line {
            display: grid;
            grid-template-columns: 90px 1fr 48px;
            gap: .65rem;
            align-items: center;
        }

        .device-trend-bar-track {
            height: 10px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .device-trend-bar-fill {
            height: 100%;
            border-radius: 999px;
            background: #0ea5e9;
        }

        .device-trend-bar-fill.is-previous {
            background: #f97316;
        }

        .device-trend-bar-line[data-metric]:not(.is-active) {
            display: none;
        }

        .device-trend-metric-toggle {
            display: inline-flex;
            gap: .5rem;
            flex-wrap: wrap;
        }

        .device-trend-metric-toggle .btn.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }

        .device-dashboard-card {
            overflow: hidden;
        }

        .device-user-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            padding: 1.35rem 1.5rem;
            background: linear-gradient(135deg, #fff 0%, #fff5f6 100%);
            border-bottom: 1px solid #f4d7dc;
        }

        .device-user-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: #0f172a;
            word-break: break-word;
        }

        .device-user-subtitle {
            color: #64748b;
            font-size: .9rem;
        }

        .device-stat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: .9rem;
        }

        .device-stat {
            border: 1px solid #edf1f7;
            border-radius: 18px;
            padding: 1rem;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
        }

        .device-stat-label {
            display: block;
            margin-bottom: .35rem;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
            font-weight: 700;
        }

        .device-stat-value {
            font-size: 1.35rem;
            line-height: 1.1;
            font-weight: 800;
            color: #0f172a;
        }

        .device-stat-meta {
            margin-top: .4rem;
            color: #64748b;
            font-size: .82rem;
        }

        .device-report-table {
            margin-bottom: 0;
        }

        .device-report-table td,
        .device-report-table th {
            vertical-align: top;
        }

        .device-report-table tbody td {
            padding-top: .9rem;
            padding-bottom: .9rem;
            border-color: #e2e8f0;
        }

        .device-table-primary {
            color: #0f172a;
            font-weight: 800;
            line-height: 1.4;
        }

        .device-table-secondary {
            margin-top: .25rem;
            color: #64748b;
            font-size: .82rem;
            line-height: 1.45;
        }

        .device-table-metric {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 3rem;
            padding: .35rem .6rem;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: .8rem;
            font-weight: 800;
        }

        .device-table-metric.is-neutral {
            background: #f8fafc;
            color: #334155;
        }

        .device-table-code {
            display: inline-flex;
            align-items: center;
            padding: .28rem .5rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-size: .78rem;
            font-weight: 700;
        }

        .device-table-row-accent {
            display: flex;
            flex-wrap: wrap;
            gap: .45rem;
            margin-top: .35rem;
        }

        .device-user-select {
            min-width: 0;
        }

        .device-card {
            border: 1px solid #edf1f7;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05);
        }

        .device-card-stack {
            display: grid;
            gap: 1rem;
        }

        .device-card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
        }

        .device-card-title {
            margin: 0;
            color: #0f172a;
            font-size: 1rem;
            font-weight: 800;
            line-height: 1.35;
        }

        .device-card-subtitle {
            margin-top: .35rem;
            color: #64748b;
            font-size: .86rem;
            line-height: 1.55;
        }

        .device-chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .device-chip {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .38rem .7rem;
            border-radius: 999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-size: .78rem;
            font-weight: 700;
        }

        .device-chip code {
            color: inherit;
        }

        .device-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: .8rem;
        }

        .device-meta-item {
            border: 1px solid #edf1f7;
            border-radius: 16px;
            padding: .85rem .95rem;
            background: #fff;
        }

        .device-meta-item dt {
            margin-bottom: .3rem;
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: #64748b;
        }

        .device-meta-item dd {
            margin: 0;
            font-size: .95rem;
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }

        .device-context {
            margin: 0;
            padding: 1rem;
            border-radius: 16px;
            background: #0f172a;
            color: #e2e8f0;
            font-size: .82rem;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .device-history-item + .device-history-item {
            border-top: 1px solid #edf1f7;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .device-modal-shell {
            display: grid;
            gap: 1.25rem;
        }

        .device-modal-summary {
            display: grid;
            gap: 1rem;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            background: linear-gradient(180deg, #fff 0%, #f8fafc 100%);
        }

        .device-modal-summary-copy {
            color: #64748b;
            font-size: .9rem;
            line-height: 1.6;
        }

        .device-timeline {
            position: relative;
            display: grid;
            gap: 1rem;
            padding-left: 1.1rem;
        }

        .device-timeline::before {
            content: "";
            position: absolute;
            top: .4rem;
            bottom: .4rem;
            left: .2rem;
            width: 2px;
            background: linear-gradient(180deg, #bae6fd 0%, #cbd5e1 100%);
        }

        .device-timeline-item {
            position: relative;
            padding: 1rem 1rem 1rem 1.15rem;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.04);
        }

        .device-timeline-item::before {
            content: "";
            position: absolute;
            top: 1.15rem;
            left: -1.5rem;
            width: .8rem;
            height: .8rem;
            border-radius: 999px;
            background: #0ea5e9;
            border: 3px solid #f8fafc;
            box-shadow: 0 0 0 1px #bae6fd;
        }

        .device-timeline-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: .8rem;
        }

        .device-timeline-title {
            margin: 0;
            color: #0f172a;
            font-size: .98rem;
            font-weight: 800;
            line-height: 1.4;
        }

        .device-timeline-date {
            color: #64748b;
            font-size: .82rem;
            white-space: nowrap;
        }

        .device-timeline-context {
            margin-top: .9rem;
        }

        .device-current-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
        }

        .device-section-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .device-section-title {
            margin: 0;
            color: #0f172a;
            font-size: 1.05rem;
            font-weight: 800;
        }

        .device-section-copy {
            margin: .25rem 0 0;
            color: #64748b;
            font-size: .9rem;
        }

        .device-report-table {
            --bs-table-bg: transparent;
        }

        .device-report-table thead th {
            border-bottom-width: 1px;
            color: #64748b;
            font-size: .74rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .device-report-table tbody tr:hover {
            --bs-table-accent-bg: #f8fafc;
        }

        @media (max-width: 1399.98px) {
            .device-toolbar-grid,
            .device-hero-grid {
                grid-template-columns: 1fr;
            }

            .device-filter-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 991.98px) {
            .device-filter-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .device-hero-meta {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767.98px) {
            .device-filter-grid,
            .device-current-filter-bar,
            .device-user-header,
            .device-card-head {
                grid-template-columns: 1fr;
                flex-direction: column;
            }

            .device-filter-field.is-wide {
                grid-column: span 1;
            }

            .device-filter-actions,
            .device-filter-actions-main,
            .device-filter-actions-meta,
            .device-panel-header,
            .device-section-head,
            .device-timeline-head,
            .device-section-banner {
                flex-direction: column;
                align-items: stretch;
            }

            .device-user-select {
                min-width: 0;
            }
        }
    </style>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="device-page-shell">
        <div class="card border-0 device-hero-card">
            <div class="card-body">
                <div class="device-hero-grid">
                    <div>
                        <div class="device-kicker">Support Ops / Error Triage</div>
                        <h1 class="device-hero-title">{{ __('Painel de Device Errors') }}</h1>
                        <p class="device-hero-copy">
                            {{ __('Monitore falhas de runtime, acompanhe recorrência por release, identifique devices afetados e filtre rapidamente o escopo de atendimento para suporte técnico e relacionamento com o usuário.') }}
                        </p>

                        <div class="device-hero-meta">
                            <div class="device-hero-metric">
                                <span class="device-hero-metric-label">{{ __('Usuário em foco') }}</span>
                                <div class="device-hero-metric-value">{{ $selectedOption?->label ?? __('Nenhum usuário encontrado') }}</div>
                            </div>
                            <div class="device-hero-metric">
                                <span class="device-hero-metric-label">{{ __('Filtro de versão') }}</span>
                                <div class="device-hero-metric-value">{{ request('app_version', $defaultAppVersion ?: '') ?: __('Todas') }}</div>
                            </div>
                            <div class="device-hero-metric">
                                <span class="device-hero-metric-label">{{ __('Último release GitHub') }}</span>
                                <div class="device-hero-metric-value">{{ $githubReleaseSummary['latest_version'] ?: '-' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="device-hero-side">
                        <div class="device-side-card">
                            <div class="device-side-title">{{ __('Contexto operacional') }}</div>
                            <p class="device-side-copy">{{ __('A página abre priorizando o latest do GitHub, mas a coleta continua aceitando versões estáveis históricas. Use o filtro de versão para comparar regressões, rollout incompleto e ruído legado.') }}</p>
                        </div>

                        @if(!empty($githubReleaseSummary['versions']))
                            <div class="device-side-card">
                                <div class="device-side-title">{{ __('Releases detectados') }}</div>
                                <div class="device-release-list">
                                    @foreach($githubReleaseSummary['versions'] as $releaseVersion)
                                        <a
                                            href="{{ route('admin.device-errors.index', array_merge(request()->except(['page', 'app_version']), ['app_version' => $releaseVersion])) }}"
                                            class="device-release-badge {{ $releaseVersion === $latestReleaseVersion ? 'is-current' : '' }} {{ $releaseVersion === $activeVersionFilter ? 'is-selected' : '' }}"
                                        >
                                            {{ $releaseVersion }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if(($deviceErrorNotices ?? collect())->isNotEmpty())
            <div class="d-grid gap-3">
                @foreach($deviceErrorNotices as $notice)
                    <div class="alert alert-{{ $notice['tone'] === 'warning' ? 'warning' : 'info' }} border-0 shadow-sm mb-0">
                        <div class="fw-semibold mb-1">{{ $notice['title'] }}</div>
                        <div>{{ $notice['description'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(((int) (($rejectedVersionTelemetry['total'] ?? 0))) > 0)
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div>
                            <div class="text-uppercase small text-muted fw-semibold">{{ __('Versões rejeitadas') }}</div>
                            <div class="fs-4 fw-bold">{{ (int) ($rejectedVersionTelemetry['total'] ?? 0) }}</div>
                            <div class="text-muted small">{{ __('Total recente de device errors ignorados por app_version inválida.') }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach(($rejectedVersionTelemetry['versions'] ?? []) as $item)
                                <span class="badge rounded-pill text-bg-warning">
                                    {{ $item['label'] }} · {{ (int) ($item['count'] ?? 0) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="device-toolbar-grid">
            <div class="card border-0 device-filter-panel">
                <div class="card-body">
                    <div class="device-panel-header">
                        <div>
                            <h2 class="device-panel-title">{{ __('Filtros de triagem') }}</h2>
                            <p class="device-panel-copy">{{ __('Combine usuário, device, origem, severidade, código, janela temporal e release para montar um recorte preciso antes de entrar no histórico detalhado.') }}</p>
                        </div>
                        <span class="device-filter-pill">{{ __('Escopo atual') }}: {{ request('app_version', $defaultAppVersion ?: '') ?: __('Todas') }}</span>
                    </div>

                    <form method="GET" action="{{ route('admin.device-errors.index') }}">
                        <div class="device-filter-grid">
                            <div class="device-filter-field is-wide">
                                <label for="device-user-select">{{ __('Usuário') }}</label>
                                <select name="selected_user" class="form-select device-user-select" id="device-user-select">
                                    @foreach($userOptions as $option)
                                        <option value="{{ $option->value }}" @selected($selectedUserValue === (string) $option->value)>
                                            {{ $option->label }} ({{ $option->error_count }})
                                        </option>
                                    @endforeach
                                </select>
                                <input type="text" class="form-control device-inline-search" id="device-user-search" placeholder="{{ __('Pesquisar usuário dentro da lista carregada') }}">
                            </div>
                            <div class="device-filter-field">
                                <label for="device-id-filter">Device ID</label>
                                <input id="device-id-filter" type="text" name="device_id" class="form-control" value="{{ request('device_id') }}">
                            </div>
                            <div class="device-filter-field">
                                <label for="device-email-filter">{{ __('Email') }}</label>
                                <input id="device-email-filter" type="text" name="user_email" class="form-control" value="{{ request('user_email') }}">
                            </div>
                            <div class="device-filter-field">
                                <label for="device-severity-filter">{{ __('Severidade') }}</label>
                                <select id="device-severity-filter" name="severity" class="form-select">
                                    <option value="">{{ __('Todas') }}</option>
                                    @foreach($severities as $item)
                                        <option value="{{ $item }}" @selected(request('severity') === $item)>{{ strtoupper($item) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="device-filter-field">
                                <label for="device-source-filter">{{ __('Origem') }}</label>
                                <select id="device-source-filter" name="source" class="form-select">
                                    <option value="">{{ __('Todas') }}</option>
                                    @foreach($sources as $item)
                                        <option value="{{ $item }}" @selected(request('source') === $item)>{{ $item }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="device-filter-field">
                                <label for="device-version-filter">{{ __('Versão app') }}</label>
                                <select id="device-version-filter" name="app_version" class="form-select">
                                    <option value="">{{ __('Todas') }}</option>
                                    @foreach($versions as $item)
                                        <option value="{{ $item }}" @selected(request('app_version') === $item)>{{ $item }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="device-filter-field">
                                <label for="device-code-filter">Code</label>
                                <input id="device-code-filter" type="text" name="code" class="form-control" value="{{ request('code') }}">
                            </div>
                            <div class="device-filter-field">
                                <label for="device-from-filter">{{ __('De') }}</label>
                                <input id="device-from-filter" type="date" name="from" class="form-control" value="{{ request('from') }}">
                            </div>
                            <div class="device-filter-field">
                                <label for="device-to-filter">{{ __('Até') }}</label>
                                <input id="device-to-filter" type="date" name="to" class="form-control" value="{{ request('to') }}">
                            </div>
                        </div>

                        <div class="device-filter-actions">
                            <div class="device-filter-actions-main">
                                <button class="btn btn-primary">{{ __('Aplicar filtros') }}</button>
                                <a href="{{ route('admin.device-errors.index') }}" class="btn btn-outline-secondary">{{ __('Limpar recorte') }}</a>
                            </div>
                            <div class="device-filter-actions-meta">
                                <span class="device-filter-pill">{{ __('Filtro padrão') }}: {{ $defaultAppVersion ?: __('sem latest detectado') }}</span>
                                @if($latestReleaseVersion)
                                    <a
                                        href="{{ route('admin.device-errors.index', array_merge(request()->except(['page', 'app_version']), ['app_version' => $latestReleaseVersion])) }}"
                                        class="btn btn-outline-primary btn-sm"
                                    >
                                        {{ __('Abrir versão atual') }}: {{ $latestReleaseVersion }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 device-sidebar-panel">
                <div class="card-body">
                    <div class="device-panel-header mb-3">
                        <div>
                            <h2 class="device-panel-title">{{ __('Resumo do escopo') }}</h2>
                            <p class="device-panel-copy">{{ __('Leitura rápida do recorte aplicado antes da triagem de devices e eventos.') }}</p>
                        </div>
                    </div>

                    <div class="device-sidebar-list">
                        <div class="device-sidebar-item">
                            <span class="device-sidebar-label">{{ __('Release latest do GitHub') }}</span>
                            <div class="device-sidebar-value">{{ $githubReleaseSummary['latest_version'] ?: '-' }}</div>
                            <div class="device-sidebar-note">
                                <a href="{{ $githubReleaseSummary['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Abrir releases') }}</a>
                                @if(!empty($githubReleaseSummary['checked_at']))
                                    <span class="mx-1">•</span>{{ \Carbon\Carbon::parse($githubReleaseSummary['checked_at'])->format('d/m/Y H:i') }}
                                @endif
                            </div>
                        </div>
                        <div class="device-sidebar-item">
                            <span class="device-sidebar-label">{{ __('Versão em análise') }}</span>
                            <div class="device-sidebar-value">{{ request('app_version', $defaultAppVersion ?: '') ?: __('Todas') }}</div>
                            <div class="device-sidebar-note">{{ __('Quando vazio, o painel considera todo o histórico persistido.') }}</div>
                        </div>
                        <div class="device-sidebar-item">
                            <span class="device-sidebar-label">{{ __('Usuário selecionado') }}</span>
                            <div class="device-sidebar-value">{{ $selectedOption?->label ?? __('Sem correspondência') }}</div>
                            <div class="device-sidebar-note">{{ __('O agrupamento principal da página continua focado em um usuário por vez.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <details class="mb-3">
            <summary class="btn btn-outline-secondary btn-sm">{{ __('Modo técnico: estatísticas e análise de regressão') }}</summary>
            <div class="mt-3">
        <div class="device-section-shell is-analytics">
            <div class="device-section-banner">
                <div>
                    <div class="device-section-kicker">{{ __('Analytics') }}</div>
                    <h2 class="device-section-banner-title">{{ __('Leitura operacional do erro') }}</h2>
                    <p class="device-section-banner-copy">{{ __('Compare releases, concentração por origem, recorrência e severidade antes de abrir o histórico detalhado por device.') }}</p>
                </div>
                <div class="device-section-banner-meta">{{ __('Visão executiva e comparação de regressão') }}</div>
            </div>

        @if($releaseComparison->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4 device-report-card">
            <div class="card-body">
                <div class="device-section-head">
                    <div>
                        <h5 class="device-section-title">{{ __('Release atual x anterior') }}</h5>
                        <div class="device-section-copy">{{ __('Comparativo de volume entre o latest detectado e a release imediatamente anterior.') }}</div>
                    </div>
                </div>
                <div class="device-stat-grid">
                    @foreach($releaseComparison as $release)
                        <div class="device-stat">
                            <span class="device-stat-label">
                                {{ $release['version'] === $latestReleaseVersion ? __('Release atual') : __('Release anterior') }}
                            </span>
                            <div class="device-stat-value" style="font-size:1.1rem;">{{ $release['version'] }}</div>
                            <div class="device-stat-meta">
                                {{ $release['error_count'] }} {{ __('erros') }} • {{ $release['device_count'] }} {{ __('devices') }} • {{ $release['user_count'] }} {{ __('usuários') }}
                            </div>
                            <div class="device-stat-meta">
                                {{ __('Último evento') }}:
                                {{ $release['latest_created_at'] ? \Carbon\Carbon::parse($release['latest_created_at'])->format('d/m/Y H:i') : '-' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

        @if($releaseTrend->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4 device-report-card">
            <div class="card-body">
                <div class="device-section-head">
                    <div>
                        <h5 class="device-section-title">{{ __('Evolução diária: atual x anterior') }}</h5>
                        <div class="device-section-copy">{{ __('Alterna entre erros, devices e usuários para medir regressão por dia.') }}</div>
                    </div>
                    <div class="device-trend-metric-toggle" data-device-trend-toggle>
                        <button type="button" class="btn btn-outline-secondary btn-sm active" data-metric-target="error">{{ __('Erros') }}</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-metric-target="device">{{ __('Devices') }}</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-metric-target="user">{{ __('Usuários') }}</button>
                    </div>
                </div>
                <div class="device-trend-list">
                    @foreach($releaseTrend as $trend)
                        <div class="device-trend-row">
                            <div class="device-trend-date">{{ \Carbon\Carbon::parse($trend['report_date'])->format('d/m') }}</div>
                            <div class="device-trend-bars">
                                <div class="device-trend-bar-line is-active" data-metric="error">
                                    <div class="small text-muted">{{ $latestReleaseVersion ?: __('Atual') }}</div>
                                    <div class="device-trend-bar-track">
                                        <div class="device-trend-bar-fill" style="width: {{ max(2, (float) $trend['latest_error_pct']) }}%;"></div>
                                    </div>
                                    <div class="small fw-bold text-end">{{ $trend['latest_error_count'] }}</div>
                                </div>
                                @if($previousReleaseVersion)
                                    <div class="device-trend-bar-line is-active" data-metric="error">
                                        <div class="small text-muted">{{ $previousReleaseVersion }}</div>
                                        <div class="device-trend-bar-track">
                                            <div class="device-trend-bar-fill is-previous" style="width: {{ max(2, (float) $trend['previous_error_pct']) }}%;"></div>
                                        </div>
                                        <div class="small fw-bold text-end">{{ $trend['previous_error_count'] }}</div>
                                    </div>
                                @endif

                                <div class="device-trend-bar-line" data-metric="device">
                                    <div class="small text-muted">{{ $latestReleaseVersion ?: __('Atual') }}</div>
                                    <div class="device-trend-bar-track">
                                        <div class="device-trend-bar-fill" style="width: {{ max(2, (float) $trend['latest_device_pct']) }}%;"></div>
                                    </div>
                                    <div class="small fw-bold text-end">{{ $trend['latest_device_count'] }}</div>
                                </div>
                                @if($previousReleaseVersion)
                                    <div class="device-trend-bar-line" data-metric="device">
                                        <div class="small text-muted">{{ $previousReleaseVersion }}</div>
                                        <div class="device-trend-bar-track">
                                            <div class="device-trend-bar-fill is-previous" style="width: {{ max(2, (float) $trend['previous_device_pct']) }}%;"></div>
                                        </div>
                                        <div class="small fw-bold text-end">{{ $trend['previous_device_count'] }}</div>
                                    </div>
                                @endif

                                <div class="device-trend-bar-line" data-metric="user">
                                    <div class="small text-muted">{{ $latestReleaseVersion ?: __('Atual') }}</div>
                                    <div class="device-trend-bar-track">
                                        <div class="device-trend-bar-fill" style="width: {{ max(2, (float) $trend['latest_user_pct']) }}%;"></div>
                                    </div>
                                    <div class="small fw-bold text-end">{{ $trend['latest_user_count'] }}</div>
                                </div>
                                @if($previousReleaseVersion)
                                    <div class="device-trend-bar-line" data-metric="user">
                                        <div class="small text-muted">{{ $previousReleaseVersion }}</div>
                                        <div class="device-trend-bar-track">
                                            <div class="device-trend-bar-fill is-previous" style="width: {{ max(2, (float) $trend['previous_user_pct']) }}%;"></div>
                                        </div>
                                        <div class="small fw-bold text-end">{{ $trend['previous_user_count'] }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

        <div class="card border-0 shadow-sm mb-4 device-user-card">
        <div class="device-user-header">
            <div>
                <div class="device-user-title">{{ $selectedOption?->label ?? __('Nenhum usuário encontrado') }}</div>
                <div class="device-user-subtitle">
                    {{ __('Triagem focada em um usuário por vez com visão de recorrência e devices afetados.') }}
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <span class="nintendo-pill">{{ __('Usuário selecionado') }}</span>
                @if($selectedOption)
                    <span class="nintendo-pill">{{ $selectedOption->error_count }} {{ __('erros') }}</span>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="device-stat-grid">
                <div class="device-stat">
                    <span class="device-stat-label">{{ __('Erros no escopo') }}</span>
                    <div class="device-stat-value">{{ $reportTotals['errors'] }}</div>
                </div>
                <div class="device-stat">
                    <span class="device-stat-label">{{ __('Devices afetados') }}</span>
                    <div class="device-stat-value">{{ $reportTotals['devices'] }}</div>
                </div>
                <div class="device-stat">
                    <span class="device-stat-label">{{ __('Usuários no filtro') }}</span>
                    <div class="device-stat-value">{{ $reportTotals['users'] }}</div>
                </div>
                <div class="device-stat">
                    <span class="device-stat-label">{{ __('Último erro') }}</span>
                    <div class="device-stat-value" style="font-size:1rem;">
                        {{ $reportTotals['latest_at'] ? \Carbon\Carbon::parse($reportTotals['latest_at'])->format('d/m/Y H:i') : '-' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

        <div class="card border-0 shadow-sm mb-4 device-report-card">
        <div class="card-body">
            <div class="device-section-head">
                <div>
                    <h5 class="device-section-title">{{ __('Análise consolidada') }}</h5>
                    <div class="device-section-copy">{{ __('Sinais prioritários para decidir se o caso é regressão, incidente operacional ou comportamento isolado.') }}</div>
                </div>
            </div>
            <div class="device-analysis-grid">
                @foreach($analysisCards as $card)
                    <div class="device-analysis-card">
                        <div class="device-analysis-title">{{ $card['title'] }}</div>
                        <div class="device-analysis-value">{{ $card['value'] }}</div>
                        <div class="device-analysis-meta">{{ $card['meta'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

        <div class="row g-4 mb-4">
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100 device-report-card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">{{ __('Erros por versão do app') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover device-report-table">
                            <thead>
                            <tr>
                                <th>{{ __('Versão') }}</th>
                                <th>{{ __('Erros') }}</th>
                                <th>{{ __('Devices') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($versionReports as $report)
                                @php
                                    $isOldVersion = request('app_version', '') === ''
                                        && $latestReleaseVersion
                                        && $report->app_version_label !== 'desconhecida'
                                        && version_compare($report->app_version_label, $latestReleaseVersion, '<');
                                @endphp
                                <tr>
                                    <td>
                                        <div class="device-table-primary">{{ $report->app_version_label }}</div>
                                        @if($report->app_version_label === $latestReleaseVersion)
                                            <div class="device-table-row-accent"><span class="device-release-chip">{{ __('Atual') }}</span></div>
                                        @elseif($isOldVersion)
                                            <div class="device-table-row-accent"><span class="device-release-chip is-old">{{ __('Antiga') }}</span></div>
                                        @endif
                                        <div class="device-table-secondary">{{ \Carbon\Carbon::parse($report->latest_created_at)->format('d/m H:i') }}</div>
                                    </td>
                                    <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                                    <td><span class="device-table-metric is-neutral">{{ $report->device_count }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">{{ __('Sem dados') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100 device-report-card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">{{ __('Erros por origem') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover device-report-table">
                            <thead>
                            <tr>
                                <th>{{ __('Origem') }}</th>
                                <th>{{ __('Erros') }}</th>
                                <th>{{ __('Devices') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($sourceReports as $report)
                                <tr>
                                    <td>
                                        <div class="device-table-primary">{{ $report->source_label }}</div>
                                        <div class="device-table-secondary">{{ \Carbon\Carbon::parse($report->latest_created_at)->format('d/m H:i') }}</div>
                                    </td>
                                    <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                                    <td><span class="device-table-metric is-neutral">{{ $report->device_count }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">{{ __('Sem dados') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100 device-report-card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">{{ __('Top recorrências') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover device-report-table">
                            <thead>
                            <tr>
                                <th>{{ __('Erro') }}</th>
                                <th>{{ __('Qtd') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($recurringReports->take(6) as $report)
                                <tr>
                                    <td>
                                        <div class="device-table-primary">{{ $report->message }}</div>
                                        <div class="device-table-secondary">
                                            {{ $report->app_version_label }} | {{ $report->source_label }} | {{ $report->code_label }}
                                        </div>
                                    </td>
                                    <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-muted">{{ __('Sem dados') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100 device-report-card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">{{ __('Consolidação por data') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover device-report-table">
                            <thead>
                            <tr>
                                <th>{{ __('Data') }}</th>
                                <th>{{ __('Versão') }}</th>
                                <th>{{ __('Erros') }}</th>
                                <th>{{ __('Devices') }}</th>
                                <th>{{ __('Usuários') }}</th>
                                <th>{{ __('Último evento') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($dailyReports as $report)
                                @php
                                    $isOldDailyVersion = request('app_version', '') === ''
                                        && $latestReleaseVersion
                                        && $report->app_version_label !== 'desconhecida'
                                        && version_compare($report->app_version_label, $latestReleaseVersion, '<');
                                @endphp
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($report->report_date)->format('d/m/Y') }}</td>
                                    <td>
                                        <span class="device-table-code">{{ $report->app_version_label }}</span>
                                        @if($report->app_version_label === $latestReleaseVersion)
                                            <div class="device-table-row-accent"><span class="device-release-chip">{{ __('Atual') }}</span></div>
                                        @elseif($isOldDailyVersion)
                                            <div class="device-table-row-accent"><span class="device-release-chip is-old">{{ __('Antiga') }}</span></div>
                                        @endif
                                    </td>
                                    <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                                    <td><span class="device-table-metric is-neutral">{{ $report->device_count }}</span></td>
                                    <td><span class="device-table-metric is-neutral">{{ $report->user_count }}</span></td>
                                    <td><div class="device-table-secondary mt-0">{{ \Carbon\Carbon::parse($report->latest_created_at)->format('d/m/Y H:i') }}</div></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted">{{ __('Sem consolidação diária para os filtros atuais.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm h-100 device-report-card">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">{{ __('Severidade consolidada') }}</h5>
                    <div class="table-responsive">
                        <table class="table table-hover device-report-table">
                            <thead>
                            <tr>
                                <th>{{ __('Severidade') }}</th>
                                <th>{{ __('Erros') }}</th>
                                <th>{{ __('Devices') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($severityReports as $report)
                                <tr>
                                    <td><span class="badge {{ $severityClass($report->severity_label) }}">{{ $severityLabel($report->severity_label) }}</span></td>
                                    <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                                    <td><span class="device-table-metric is-neutral">{{ $report->device_count }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">{{ __('Sem dados de severidade.') }}</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

        <div class="card border-0 shadow-sm mb-4 device-report-card">
        <div class="card-body">
            <div class="device-section-head">
                <div>
                    <h5 class="device-section-title">{{ __('Relatório de erros recorrentes') }}</h5>
                    <div class="device-section-copy">{{ __('Mensagens com maior repetição no recorte ativo, com versão, origem e timestamp do último evento.') }}</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover device-report-table">
                    <thead>
                    <tr>
                        <th>{{ __('Mensagem') }}</th>
                        <th>{{ __('Versão') }}</th>
                        <th>{{ __('Origem') }}</th>
                        <th>Code</th>
                        <th>{{ __('Erros') }}</th>
                        <th>{{ __('Devices') }}</th>
                        <th>{{ __('Último evento') }}</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($recurringReports as $report)
                        <tr>
                            <td><div class="device-table-primary">{{ $report->message }}</div></td>
                            <td><span class="device-table-code">{{ $report->app_version_label }}</span></td>
                            <td><div class="device-table-primary">{{ $report->source_label }}</div></td>
                            <td><span class="device-table-code">{{ $report->code_label }}</span></td>
                            <td><span class="device-table-metric">{{ $report->error_count }}</span></td>
                            <td><span class="device-table-metric is-neutral">{{ $report->device_count }}</span></td>
                            <td><div class="device-table-secondary mt-0">{{ \Carbon\Carbon::parse($report->latest_created_at)->format('d/m/Y H:i') }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">{{ __('Sem dados recorrentes para os filtros atuais.') }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            </div>
        </div>
        </div>

            </div>
        </details>

        <div class="device-section-shell">
            <div class="device-section-banner">
                <div>
                    <div class="device-section-kicker">{{ __('CRM Support Queue') }}</div>
                    <h2 class="device-section-banner-title">{{ __('Fila de atendimento (visão humana)') }}</h2>
                    <p class="device-section-banner-copy">{{ __('Priorize atendimento por cliente, impacto e próxima ação recomendada. Use esta área para operação; os detalhes técnicos ficam na seção de investigação logo abaixo.') }}</p>
                </div>
                <div class="device-section-banner-meta">{{ __('Orientado a atendimento') }}</div>
            </div>

            <div class="row g-3">
                @forelse($deviceErrors as $group)
                    @php
                        $latest = $group->latest_error;
                        $guidance = $group->latest_guidance ?? null;
                        $reportedAt = optional($latest?->reported_at ?? $latest?->created_at)->format('d/m/Y H:i:s');
                        $customerName = trim((string) ($group->user?->name ?? 'Cliente sem nome'));
                        $customerEmail = trim((string) ($group->user?->email ?? 'Sem e-mail vinculado'));
                        $tone = (string) ($guidance['tone'] ?? 'secondary');
                        $priorityBadge = $tone === 'danger' ? 'bg-danger' : ($tone === 'warning' ? 'bg-warning text-dark' : ($tone === 'info' ? 'bg-info text-dark' : 'bg-secondary'));
                        $statusLabel = $tone === 'danger' ? 'Ação imediata' : ($tone === 'warning' ? 'Acompanhar de perto' : 'Monitorar');
                    @endphp
                    <div class="col-12 col-xl-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body d-grid gap-2">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="small text-muted">Cliente</div>
                                        <div class="fw-bold">{{ $customerName }}</div>
                                        <div class="small text-muted">{{ $customerEmail }}</div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge {{ $priorityBadge }}">{{ $statusLabel }}</span>
                                        <div class="small text-muted mt-1">{{ $group->error_count }} evento(s)</div>
                                    </div>
                                </div>

                                <div class="small"><strong>Problema:</strong> {{ $guidance['title'] ?? ($latest?->message ?: 'Sem mensagem') }}</div>
                                <div class="small"><strong>Significa:</strong> {{ $guidance['meaning'] ?? '-' }}</div>
                                <div class="small"><strong>Impacto no usuário:</strong> {{ $guidance['impact'] ?? '-' }}</div>
                                <div class="small"><strong>Próxima ação:</strong> {{ $guidance['action'] ?? '-' }}</div>

                                <div class="d-flex flex-wrap gap-2 small text-muted">
                                    <span>Último evento: {{ $reportedAt ?: '-' }}</span>
                                    <span>•</span>
                                    <span>Device: <code>{{ $group->device_id }}</code></span>
                                </div>

                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="short">Copiar resposta curta</button>
                                    <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="full">Copiar resposta completa</button>
                                    @if($latest)
                                        <a href="{{ route('admin.device-errors.show', $latest->id) }}" class="btn btn-sm btn-outline-secondary">{{ __('Abrir técnico') }}</a>
                                    @endif
                                </div>

                                <div class="d-none js-reply-short">{{ $guidance['reply_short'] ?? '' }}</div>
                                <div class="d-none js-reply-full">{{ $guidance['reply_full'] ?? '' }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body text-center py-4 text-muted">{{ __('Sem itens na fila CRM para os filtros atuais.') }}</div>
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        <details class="mb-3">
            <summary class="btn btn-outline-secondary btn-sm">{{ __('Modo técnico: histórico detalhado por device') }}</summary>
            <div class="mt-3">
        <div class="device-section-shell is-investigation">
            <div class="device-section-banner">
                <div>
                    <div class="device-section-kicker">{{ __('Investigation') }}</div>
                    <h2 class="device-section-banner-title">{{ __('Devices e histórico de incidentes') }}</h2>
                    <p class="device-section-banner-copy">{{ __('Cada card representa um device agrupado no recorte ativo, com acesso ao histórico cronológico, contexto técnico e sinais de impacto.') }}</p>
                </div>
                <div class="device-section-banner-meta">{{ __('Triagem por device') }}</div>
            </div>

        <div class="row g-3">
        @forelse($deviceErrors as $group)
            @php
                $latest = $group->latest_error;
                $modalId = 'device-error-modal-' . \Illuminate\Support\Str::slug($group->group_key);
                $reportedAt = optional($latest?->reported_at ?? $latest?->created_at)->format('d/m/Y H:i:s');
                $latestGroupVersion = (string) ($latest?->app_version ?: '');
                $isCurrentGroupVersion = $latestGroupVersion !== '' && $latestGroupVersion === $latestReleaseVersion;
                $isOldGroupVersion = $latestGroupVersion !== '' && $latestReleaseVersion && version_compare($latestGroupVersion, $latestReleaseVersion, '<');
                $groupVersionClass = $isCurrentGroupVersion ? 'is-current' : ($isOldGroupVersion ? 'is-old' : '');
            @endphp

            <div class="col-12 col-xl-6">
                <div class="card h-100 border-0 device-card">
                    <div class="card-body device-card-stack">
                        <div class="device-card-head">
                            <div>
                                <div class="text-muted small mb-1">Device ID</div>
                                <div class="fw-bold text-break"><code>{{ $group->device_id }}</code></div>
                                @if($latestGroupVersion !== '')
                                    <div class="mt-2">
                                        <span class="device-release-chip {{ $groupVersionClass }}">
                                            {{ $isCurrentGroupVersion ? __('Versão atual') : ($isOldGroupVersion ? __('Versão antiga') : __('Outra versão')) }}: {{ $latestGroupVersion }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <div class="d-flex flex-wrap justify-content-end gap-2">
                                @foreach($group->severity_counts->sortDesc() as $severity => $count)
                                    <span class="badge {{ $severityClass($severity) }}">{{ $severityLabel($severity) }}: {{ $count }}</span>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <h6 class="device-card-title">{{ $latest?->message ?: __('Sem mensagem') }}</h6>
                            <div class="device-card-subtitle">
                                {{ __('Último evento em') }} {{ $reportedAt ?: '-' }}
                                @if($group->user?->email)
                                    <span class="mx-1">•</span>{{ $group->user->email }}
                                @endif
                            </div>
                        </div>

                        <div class="device-stat-grid">
                            <div class="device-stat">
                                <span class="device-stat-label">{{ __('Erros') }}</span>
                                <div class="device-stat-value">{{ $group->error_count }}</div>
                            </div>
                            <div class="device-stat">
                                <span class="device-stat-label">{{ __('Versão app') }}</span>
                                <div class="device-stat-value" style="font-size:1rem;">{{ $latest?->app_version ?: '-' }}</div>
                            </div>
                            <div class="device-stat">
                                <span class="device-stat-label">{{ __('Origem') }}</span>
                                <div class="device-stat-value" style="font-size:1rem;">{{ $latest?->source ?: '-' }}</div>
                            </div>
                        </div>

                        <div class="device-chip-row">
                            <span class="device-chip">Code: <code>{{ $latest?->code ?: '-' }}</code></span>
                            <span class="device-chip">
                                Network:
                                {{ $latest?->network_type ?: '-' }}
                                @if(!is_null($latest?->network_connected))
                                    / {{ $latest->network_connected ? 'online' : 'offline' }}
                                @endif
                            </span>
                            <span class="device-chip">{{ __('Firmware') }}: {{ $latest?->firmware_version ?: ($latest?->hos_version ?: '-') }}</span>
                        </div>

                        @if($group->latest_guidance)
                            <div class="{{ $guidanceToneClass($group->latest_guidance['tone'] ?? null) }} mb-0 py-2">
                                <div class="fw-bold small mb-1">{{ $group->latest_guidance['title'] ?? 'Leitura de suporte' }}</div>
                                <div class="small"><strong>Significa:</strong> {{ $group->latest_guidance['meaning'] ?? '-' }}</div>
                                <div class="small"><strong>Impacto:</strong> {{ $group->latest_guidance['impact'] ?? '-' }}</div>
                                <div class="small"><strong>Ação sugerida:</strong> {{ $group->latest_guidance['action'] ?? '-' }}</div>
                                <div class="small mt-1"><strong>Resposta pronta:</strong></div>
                                <div class="btn-group btn-group-sm mt-1" role="group">
                                    <button type="button" class="btn btn-outline-dark active js-reply-mode" data-mode="short">Curta</button>
                                    <button type="button" class="btn btn-outline-dark js-reply-mode" data-mode="full">Completa</button>
                                </div>
                                <div class="small mt-2 js-reply-short">{{ $group->latest_guidance['reply_short'] ?? '-' }}</div>
                                <div class="small mt-2 js-reply-full d-none">{{ $group->latest_guidance['reply_full'] ?? '-' }}</div>
                                <div class="d-flex gap-2 mt-2">
                                    <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="short">Copiar curta</button>
                                    <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="full">Copiar completa</button>
                                </div>
                            </div>
                        @endif

                        <div class="mt-auto d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                                {{ __('Abrir histórico') }}
                            </button>
                            @if($latest)
                                <a href="{{ route('admin.device-errors.show', $latest->id) }}" class="btn btn-outline-secondary btn-sm">
                                    {{ __('Página completa') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header align-items-start">
                            <div>
                                <h5 class="modal-title mb-1">{{ __('Detalhes do Device Error') }}</h5>
                                <div class="small text-muted text-break">
                                    <strong>{{ __('Usuário') }}:</strong> {{ $selectedOption?->label ?? '-' }}
                                    <span class="mx-2">•</span>
                                    <strong>Device ID:</strong> <code>{{ $group->device_id }}</code>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body d-flex flex-column gap-4">
                            <div class="device-modal-shell">
                                <div class="device-modal-summary">
                                    <div class="device-modal-summary-copy">
                                        {{ __('Use esta visão para entender sequência, severidade, versão, contexto técnico e padrão de rede do device selecionado.') }}
                                    </div>
                                    <div class="device-stat-grid">
                                        <div class="device-stat">
                                            <span class="device-stat-label">{{ __('Total de erros') }}</span>
                                            <div class="device-stat-value">{{ $group->error_count }}</div>
                                        </div>
                                        <div class="device-stat">
                                            <span class="device-stat-label">{{ __('Última versão') }}</span>
                                            <div class="device-stat-value" style="font-size:1rem;">{{ $latest?->app_version ?: '-' }}</div>
                                        </div>
                                        <div class="device-stat">
                                            <span class="device-stat-label">{{ __('Última origem') }}</span>
                                            <div class="device-stat-value" style="font-size:1rem;">{{ $latest?->source ?: '-' }}</div>
                                        </div>
                                        <div class="device-stat">
                                            <span class="device-stat-label">{{ __('Último reporte') }}</span>
                                            <div class="device-stat-value" style="font-size:1rem;">{{ $reportedAt ?: '-' }}</div>
                                        </div>
                                    </div>

                                    <div class="device-meta-grid">
                                        <dl class="device-meta-item"><dt>App Version</dt><dd>{{ $latest?->app_version ?: '-' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>Telemetry Version</dt><dd>{{ $latest?->telemetry_version ?? '-' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>Program ID</dt><dd>{{ $latest?->program_id ?: '-' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>Firmware / HOS</dt><dd>{{ $latest?->firmware_version ?: '-' }} / {{ $latest?->hos_version ?: '-' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>CFW / Atmosphere</dt><dd>{{ $latest?->cfw ?: '-' }} {{ $latest?->cfw_version ?: '' }} {{ $latest?->atmosphere_version ?: '' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>{{ __('Modelo') }}</dt><dd>{{ $latest?->console_model ?: '-' }}</dd></dl>
                                        <dl class="device-meta-item"><dt>Network</dt><dd>{{ $latest?->network_type ?: '-' }} @if(!is_null($latest?->network_connected))/ {{ $latest->network_connected ? 'Sim' : 'Não' }} @endif @if(!is_null($latest?->wifi_percent))/ {{ $latest->wifi_percent }}% @endif</dd></dl>
                                        <dl class="device-meta-item"><dt>Current IP</dt><dd>{{ $latest?->current_ip ?: '-' }}</dd></dl>
                                    </div>
                                </div>

                                <div>
                                    <h6 class="fw-bold mb-3">{{ __('Timeline de eventos') }}</h6>
                                    <div class="device-timeline">
                                        @foreach($group->errors as $error)
                                            @php
                                                $eventVersion = (string) ($error->app_version ?: '');
                                                $isCurrentEventVersion = $eventVersion !== '' && $eventVersion === $latestReleaseVersion;
                                                $isOldEventVersion = $eventVersion !== '' && $latestReleaseVersion && version_compare($eventVersion, $latestReleaseVersion, '<');
                                                $eventVersionClass = $isCurrentEventVersion ? 'is-current' : ($isOldEventVersion ? 'is-old' : '');
                                            @endphp
                                            <article class="device-timeline-item">
                                                <div class="device-timeline-head">
                                                    <div>
                                                        <h6 class="device-timeline-title">#{{ $error->id }} · {{ $error->message }}</h6>
                                                    </div>
                                                    <div class="device-timeline-date">{{ optional($error->reported_at ?? $error->created_at)->format('d/m/Y H:i:s') }}</div>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2 mb-3">
                                                    <span class="badge {{ $severityClass($error->severity) }}">{{ strtoupper((string) $error->severity) }}</span>
                                                    <span class="badge bg-light text-dark">{{ $error->source ?: '-' }}</span>
                                                    <span class="badge bg-light text-dark">Code: {{ $error->code ?: '-' }}</span>
                                                    <span class="badge bg-light text-dark">App: {{ $error->app_version ?: '-' }}</span>
                                                    @if($eventVersion !== '')
                                                        <span class="device-release-chip {{ $eventVersionClass }}">
                                                            {{ $isCurrentEventVersion ? __('Versão atual') : ($isOldEventVersion ? __('Versão antiga') : __('Outra versão')) }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <div class="device-meta-grid">
                                                    <dl class="device-meta-item"><dt>Network</dt><dd>{{ $error->network_type ?: '-' }} @if(!is_null($error->network_connected))/ {{ $error->network_connected ? 'Sim' : 'Não' }} @endif @if(!is_null($error->wifi_percent))/ {{ $error->wifi_percent }}% @endif</dd></dl>
                                                    <dl class="device-meta-item"><dt>Current IP</dt><dd>{{ $error->current_ip ?: ($error->ip_address ?: '-') }}</dd></dl>
                                                    <dl class="device-meta-item"><dt>User-Agent</dt><dd>{{ $error->user_agent ?: '-' }}</dd></dl>
                                                    <dl class="device-meta-item"><dt>{{ __('Origem') }}</dt><dd>{{ $error->source ?: '-' }}</dd></dl>
                                                </div>
                                                @php($eventGuidance = $group->timeline_guidance[$error->id] ?? null)
                                                @if($eventGuidance)
                                                    <div class="{{ $guidanceToneClass($eventGuidance['tone'] ?? null) }} py-2 mt-2">
                                                        <div class="fw-bold small mb-1">{{ $eventGuidance['title'] ?? 'Leitura de suporte' }}</div>
                                                        <div class="small"><strong>Significa:</strong> {{ $eventGuidance['meaning'] ?? '-' }}</div>
                                                        <div class="small"><strong>Impacto:</strong> {{ $eventGuidance['impact'] ?? '-' }}</div>
                                                        <div class="small"><strong>Ação sugerida:</strong> {{ $eventGuidance['action'] ?? '-' }}</div>
                                                        <div class="small mt-1"><strong>Resposta pronta:</strong></div>
                                                        <div class="btn-group btn-group-sm mt-1" role="group">
                                                            <button type="button" class="btn btn-outline-dark active js-reply-mode" data-mode="short">Curta</button>
                                                            <button type="button" class="btn btn-outline-dark js-reply-mode" data-mode="full">Completa</button>
                                                        </div>
                                                        <div class="small mt-2 js-reply-short">{{ $eventGuidance['reply_short'] ?? '-' }}</div>
                                                        <div class="small mt-2 js-reply-full d-none">{{ $eventGuidance['reply_full'] ?? '-' }}</div>
                                                        <div class="d-flex gap-2 mt-2">
                                                            <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="short">Copiar curta</button>
                                                            <button type="button" class="btn btn-sm btn-outline-dark js-copy-reply" data-copy="full">Copiar completa</button>
                                                        </div>
                                                    </div>
                                                @endif
                                                <div class="device-timeline-context">
                                                    <pre class="device-context">{{ json_encode($error->context ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </div>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            @if($latest)
                                <a href="{{ route('admin.device-errors.show', $latest->id) }}" class="btn btn-outline-secondary">{{ __('Abrir página completa') }}</a>
                            @endif
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">{{ __('Fechar') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        {{ __('Nenhum device encontrado para o usuário e filtros informados.') }}
                    </div>
                </div>
            </div>
        @endforelse
    </div>

        <div class="mt-4">
            {{ $deviceErrors->links() }}
        </div>
        </div>
            </div>
        </details>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const search = document.getElementById('device-user-search');
            const select = document.getElementById('device-user-select');

            if (search && select) {
                const originalOptions = Array.from(select.options).map(function (option) {
                    return {
                        value: option.value,
                        text: option.text,
                        selected: option.selected,
                    };
                });

                search.addEventListener('input', function () {
                    const term = search.value.trim().toLowerCase();
                    const currentValue = select.value;

                    select.innerHTML = '';

                    originalOptions
                        .filter(function (option) {
                            return term === '' || option.text.toLowerCase().includes(term);
                        })
                        .forEach(function (option) {
                            const node = document.createElement('option');
                            node.value = option.value;
                            node.textContent = option.text;
                            node.selected = option.value === currentValue || (term !== '' && option.selected);
                            select.appendChild(node);
                        });
                });
            }

            const trendToggle = document.querySelector('[data-device-trend-toggle]');
            if (trendToggle) {
                const buttons = Array.from(trendToggle.querySelectorAll('[data-metric-target]'));
                const lines = Array.from(document.querySelectorAll('.device-trend-bar-line[data-metric]'));

                const applyMetric = function (metric) {
                    buttons.forEach(function (button) {
                        button.classList.toggle('active', button.dataset.metricTarget === metric);
                    });

                    lines.forEach(function (line) {
                        line.classList.toggle('is-active', line.dataset.metric === metric);
                    });
                };

                buttons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        applyMetric(button.dataset.metricTarget || 'error');
                    });
                });
            }

            document.querySelectorAll('.js-reply-mode').forEach(function (button) {
                button.addEventListener('click', function () {
                    const container = button.closest('.alert');
                    if (!container) return;
                    const mode = button.dataset.mode || 'short';
                    container.querySelectorAll('.js-reply-mode').forEach(function (b) {
                        b.classList.toggle('active', b === button);
                    });
                    const shortEl = container.querySelector('.js-reply-short');
                    const fullEl = container.querySelector('.js-reply-full');
                    if (shortEl && fullEl) {
                        shortEl.classList.toggle('d-none', mode !== 'short');
                        fullEl.classList.toggle('d-none', mode !== 'full');
                    }
                });
            });

            document.querySelectorAll('.js-copy-reply').forEach(function (button) {
                button.addEventListener('click', function () {
                    const container = button.closest('.alert') || button.closest('.card-body');
                    const copyMode = button.dataset.copy || 'short';
                    const selector = copyMode === 'full' ? '.js-reply-full' : '.js-reply-short';
                    const textEl = container ? container.querySelector(selector) : null;
                    const text = textEl ? textEl.textContent.trim() : '';
                    if (!text) return;
                    navigator.clipboard.writeText(text).then(function () {
                        const prev = button.textContent;
                        button.textContent = 'Copiado';
                        setTimeout(function () { button.textContent = prev; }, 1200);
                    });
                });
            });
        });
    </script>
@endsection
