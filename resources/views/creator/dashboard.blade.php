@extends('layouts.admin')

@section('title', 'Painel do Divulgador')
@section('breadcrumb', 'Divulgador / Dashboard')

@section('content')
    @php
        $funnel = [
            ['label' => 'Leads totais', 'value' => (int) $referredCount, 'rate' => 100.0, 'class' => 'bg-secondary'],
            ['label' => 'Verificados', 'value' => (int) $verifiedCount, 'rate' => (float) $verifiedRate, 'class' => 'bg-info'],
            ['label' => 'Primeira compra', 'value' => (int) $referredSupportersCount, 'rate' => (float) $conversionRate, 'class' => 'bg-primary'],
            ['label' => 'Premium 12m', 'value' => (int) $premiumConvertedCount, 'rate' => (float) $premiumConversionRate, 'class' => 'bg-success'],
        ];
        $supportStageMap = [
            'premium' => ['class' => 'bg-success text-white', 'label' => 'Premium 12m'],
            'warm' => ['class' => 'bg-warning text-dark', 'label' => 'Em aquecimento'],
            'new' => ['class' => 'bg-light text-muted', 'label' => 'Novo comprador'],
        ];
    @endphp
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Leads indicados</small>
                    <h3 class="mb-0">{{ number_format((int) $referredCount, 0, ',', '.') }}</h3>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Leads verificados</small>
                    <h3 class="mb-0">{{ number_format((int) $verifiedCount, 0, ',', '.') }}</h3>
                    <small class="text-muted">{{ number_format((float) $verifiedRate, 1, ',', '.') }}% da base indicada</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Compradores convertidos</small>
                    <h3 class="mb-0">{{ number_format((float) $conversionRate, 1, ',', '.') }}%</h3>
                    <small class="text-muted">{{ number_format((int) $referredSupportersCount, 0, ',', '.') }} comprador(es) únicos</small>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <small class="text-muted d-block">Premium 12m</small>
                    <h3 class="mb-0">{{ number_format((int) $premiumConvertedCount, 0, ',', '.') }}</h3>
                    <small class="text-muted">{{ number_format((float) $premiumConversionRate, 1, ',', '.') }}% da base | {{ number_format((float) $buyerToPremiumRate, 1, ',', '.') }}% dos compradores</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">Funil de vendas</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($funnel as $step)
                            <div class="col-md-6 col-xl-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <small class="text-muted d-block">{{ $step['label'] }}</small>
                                    <strong class="fs-4 d-block">{{ number_format((int) $step['value'], 0, ',', '.') }}</strong>
                                    <div class="progress mt-3" style="height: 8px;">
                                        <div class="progress-bar {{ $step['class'] }}" style="width: {{ min(100, (float) $step['rate']) }}%"></div>
                                    </div>
                                    <small class="text-muted d-block mt-2">{{ number_format((float) $step['rate'], 1, ',', '.') }}%</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-muted small mt-3 mb-0">O corte premium considera apoio acumulado de pelo menos {{ number_format((float) $annualSupportThreshold, 2, ',', '.') }} coins nos últimos 12 meses. 1 coin = 1 unidade da moeda do pagamento.</p>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">Dashboard financeiro</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Comissão disponível</small>
                        <strong>R$ {{ number_format((float) $referralCommissionBalance, 2, ',', '.') }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Receita referral total</small>
                        <strong>R$ {{ number_format((float) $referralRevenue, 2, ',', '.') }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Receita últimos 30 dias</small>
                        <strong>R$ {{ number_format((float) $referralRevenueLast30Days, 2, ',', '.') }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Ticket médio</small>
                        <strong>R$ {{ number_format((float) $averageTicket, 2, ',', '.') }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Receita por lead</small>
                        <strong>R$ {{ number_format((float) $revenuePerLead, 2, ',', '.') }}</strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Receita por comprador</small>
                        <strong>R$ {{ number_format((float) $revenuePerBuyer, 2, ',', '.') }}</strong>
                    </div>
                    <hr>
                    <div class="small text-muted">
                        Vendas referral: <strong>{{ number_format((int) $referralSalesCount, 0, ',', '.') }}</strong><br>
                        Compradores 30d: <strong>{{ number_format((int) $buyersLast30Days, 0, ',', '.') }}</strong><br>
                        Comissão total gerada: <strong>R$ {{ number_format((float) $referralCommissionEarned, 2, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">Seu canal e link de convite</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Link referral</small>
                        <div class="input-group">
                            <input id="referralLinkInput" type="text" class="form-control" readonly value="{{ $referralLink }}">
                            <button type="button" class="btn btn-outline-primary" onclick="copyReferralLink()">Copiar</button>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-muted d-block">Canal</small>
                            <strong>{{ auth()->user()->creator_channel_name ?: '-' }}</strong>
                            @if(!empty(auth()->user()->creator_channel_url))
                                <div><a href="{{ auth()->user()->creator_channel_url }}" target="_blank" rel="noopener noreferrer">{{ auth()->user()->creator_channel_url }}</a></div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted d-block">Contato</small>
                            <strong>{{ auth()->user()->creator_contact_email ?: auth()->user()->email }}</strong>
                            @if(!empty(auth()->user()->creator_media_kit_url))
                                <div><a href="{{ auth()->user()->creator_media_kit_url }}" target="_blank" rel="noopener noreferrer">Media kit</a></div>
                            @endif
                        </div>
                    </div>
                    <p class="text-muted small mt-3 mb-0">{{ auth()->user()->creator_bio ?: 'Defina sua bio e links em Configurações para melhorar seu perfil de divulgação.' }}</p>
                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <a href="{{ route('settings.index') }}" class="btn btn-primary btn-sm">Editar perfil de divulgador</a>
                        <a href="{{ route('posts.index') }}" class="btn btn-outline-secondary btn-sm">Publicar anúncio no mural</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">Últimas vendas referral</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Usuário</th>
                                    <th>Valor</th>
                                    <th>Comissão</th>
                                    <th>Suporte 12m</th>
                                    <th>Estágio</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentReferralDonations as $donation)
                                    @php
                                        $stage = $supportStageMap[$donation->support_stage] ?? $supportStageMap['new'];
                                    @endphp
                                    <tr>
                                        <td>{{ optional($donation->paid_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                        <td>{{ $donation->user->name ?? ('#' . $donation->user_id) }}</td>
                                        <td>{{ number_format((float) $donation->amount, 2, ',', '.') }} coins</td>
                                        <td>{{ number_format((float) $donation->referral_commission_amount, 2, ',', '.') }} coins</td>
                                        <td>{{ number_format((float) ($donation->support_total_12m ?? 0), 2, ',', '.') }} coins</td>
                                        <td><span class="badge {{ $stage['class'] }}">{{ $stage['label'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Sem vendas referral ainda.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-transparent">
                    <h5 class="mb-0">Performance de conteúdo</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Posts totais</small>
                        <strong>{{ number_format((int) $totalPosts, 0, ',', '.') }}</strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Posts marcados como anúncio</small>
                        <strong>{{ number_format((int) $announcementPosts, 0, ',', '.') }}</strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Curtidas recebidas</small>
                        <strong>{{ number_format((int) $likesReceived, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-transparent">
            <h5 class="mb-0">Usuários cadastrados por você</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>E-mail</th>
                            <th>Cadastro</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($referredUsers as $refUser)
                            <tr>
                                <td>{{ $refUser->id }}</td>
                                <td>{{ $refUser->name }}</td>
                                <td>{{ $refUser->email }}</td>
                                <td>{{ optional($refUser->created_at)->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($refUser->email_verified_at)
                                        <span class="badge bg-success">Verificado</span>
                                    @else
                                        <span class="badge bg-secondary">Pendente</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Nenhum usuário cadastrado via seu código ainda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">
            {{ $referredUsers->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function copyReferralLink() {
            const input = document.getElementById('referralLinkInput');
            if (!input) return;
            input.select();
            input.setSelectionRange(0, 99999);
            document.execCommand('copy');
        }
    </script>
@endpush
