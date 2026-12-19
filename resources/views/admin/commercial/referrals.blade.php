@extends('layouts.admin')

@section('title', 'Referral Performance')
@section('breadcrumb', 'Referral Performance')

@section('content')
<div class="container-fluid">
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Growth & Comercial - Referral Performance</h5>
                    <p class="text-muted mb-0">Visao consolidada de quem trouxe referrals e o impacto comercial gerado.</p>
                </div>
                <form method="GET" action="{{ route('admin.commercial.referrals.index') }}" class="d-flex gap-2">
                    <input
                        type="text"
                        name="q"
                        class="form-control"
                        value="{{ $search }}"
                        placeholder="Buscar por nome, email, ID ou codigo referral">
                    <button type="submit" class="btn btn-outline-primary">Buscar</button>
                </form>
            </div>

            <div class="row g-3">
                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Referrals ativos</small>
                        <strong>{{ number_format((int) ($summary->active_referrers_total ?? 0), 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Contas indicadas</small>
                        <strong>{{ number_format((int) ($totalReferredAccounts ?? 0), 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Vendas referral</small>
                        <strong>{{ number_format((int) ($summary->referral_sales_total ?? 0), 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Compradores unicos</small>
                        <strong>{{ number_format((int) ($summary->referred_buyers_total ?? 0), 0, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Receita bruta gerada</small>
                        <strong>R$ {{ number_format((float) ($summary->gross_revenue_total ?? 0), 2, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Comissao gerada</small>
                        <strong>R$ {{ number_format((float) ($summary->commission_generated_total ?? 0), 2, ',', '.') }}</strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">Desconto para compradores</small>
                        <strong>R$ {{ number_format((float) ($summary->discount_generated_total ?? 0), 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                    <tr>
                        <th>Referrer</th>
                        <th>Indicados</th>
                        <th>Compradores</th>
                        <th>Vendas</th>
                        <th>Receita</th>
                        <th>Comissao</th>
                        <th>Saldo</th>
                        <th>Ultima venda</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($referrers as $referrer)
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <a href="{{ route('admin.users.show', ['id' => $referrer->id]) }}">
                                        #{{ $referrer->id }} - {{ $referrer->name ?: 'Sem nome' }}
                                    </a>
                                </div>
                                <div class="text-muted small">{{ $referrer->email ?: '-' }}</div>
                                <div class="small">
                                    <span class="badge bg-light text-dark">{{ strtoupper((string) ($referrer->type ?: '-')) }}</span>
                                    <span class="badge bg-secondary">COD: {{ strtoupper((string) ($referrer->referral_code ?: '-')) }}</span>
                                </div>
                            </td>
                            <td>{{ number_format((int) $referrer->referred_accounts_count, 0, ',', '.') }}</td>
                            <td>{{ number_format((int) $referrer->referred_buyers_count, 0, ',', '.') }}</td>
                            <td>{{ number_format((int) $referrer->referral_sales_count, 0, ',', '.') }}</td>
                            <td>R$ {{ number_format((float) $referrer->gross_revenue, 2, ',', '.') }}</td>
                            <td>R$ {{ number_format((float) $referrer->commission_generated, 2, ',', '.') }}</td>
                            <td>R$ {{ number_format((float) $referrer->referral_commission_balance, 2, ',', '.') }}</td>
                            <td>
                                @if($referrer->last_referral_at)
                                    {{ \Illuminate\Support\Carbon::parse($referrer->last_referral_at)->format('d/m/Y H:i') }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Nenhum referrer com atividade encontrado.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $referrers->withQueryString()->links() }}
        </div>
    </div>
</div>
@endsection

