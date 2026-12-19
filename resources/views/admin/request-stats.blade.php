@extends('layouts.admin')

@section('title', 'Uso dos Controladores')
@section('breadcrumb', 'Relatórios / Monitor de Requisições')

@section('content')
    @php use Carbon\Carbon; @endphp

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-3">
        <div>
            <h3 class="mb-1">Monitor de Requisições por Controlador</h3>
            <p class="text-muted mb-0">Análise das chamadas aos controladores mais sensíveis dos últimos {{ $days }} dias.</p>
        </div>
        <form class="row g-2" method="get">
            <div class="col-auto">
                <label class="form-label" for="days">Período</label>
                <select class="form-select" id="days" name="days" onchange="this.form.submit()">
                    @foreach([1, 3, 7, 14, 30] as $option)
                        <option value="{{ $option }}" {{ $days === $option ? 'selected' : '' }}>{{ $option }} dia{{ $option === 1 ? '' : 's' }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <div class="row g-3">
        @foreach($stats as $controller => $info)
            @php
                $controllerTotal = collect($info['methods'])->sum('total');
                $maxTrend = collect($info['trend'])->max('count') ?: 1;
            @endphp
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header border-0 bg-white">
                        <div class="d-flex flex-column">
                            <div class="d-flex align-items-center">
                                <h5 class="mb-0">{{ $controller }}</h5>
                                <span class="badge bg-outline-dark text-dark ms-auto">Últimos {{ $days }} dias</span>
                            </div>
                            <small class="text-muted">Acumulado geral: {{ number_format($controllerTotal, 0, ',', '.') }} chamadas</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-borderless align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Método</th>
                                        <th class="text-end">Total</th>
                                        <th class="text-end">Últimos {{ $days }} dias</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($info['methods'] as $method => $metrics)
                                        <tr>
                                            <td>{{ $method }}</td>
                                            <td class="text-end">{{ number_format($metrics['total'], 0, ',', '.') }}</td>
                                            <td class="text-end">{{ number_format($metrics['last_days'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Sem dados registrados ainda.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column gap-2">
                            @foreach($info['trend'] as $day)
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-muted small" style="width: 60px;">{{ Carbon::parse($day['date'])->format('d/m') }}</span>
                                    <div class="flex-grow-1 bg-light rounded-pill" style="height: 6px;">
                                        <div class="rounded-pill" style="background: linear-gradient(90deg, #28a745, #2c7be5); height: 6px; width: {{ $maxTrend ? min(100, ($day['count'] / $maxTrend) * 100) : 0 }}%;"></div>
                                    </div>
                                    <strong class="text-nowrap">{{ $day['count'] }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
