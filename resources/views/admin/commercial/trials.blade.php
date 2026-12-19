@extends('layouts.admin')

@section('title', 'Trials & Conversão')

@section('content')
<style>
    .trial-kpi-card .kpi-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .05em; opacity: .8; }
    .trial-kpi-card .kpi-value { font-size: 1.55rem; font-weight: 700; line-height: 1.2; }
    .trial-badge-date { font-size: .72rem; }
    .trial-row-select { width: 18px; height: 18px; }
    .trial-mobile-cards { display: none; }
    .trial-user-chip { font-size: .72rem; border: 1px solid rgba(0,0,0,.1); border-radius: 999px; padding: .15rem .55rem; background: rgba(0,0,0,.03); }

    @media (max-width: 991.98px) {
        .trial-desktop-table { display: none; }
        .trial-mobile-cards { display: block; }
    }
</style>

<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Growth & Comercial - Trials & Conversão</h4>
        <div class="small text-muted">
            Mostrando {{ $rows->count() }} de {{ (int) $totalRows }} registros (página {{ (int) $page }})
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Total trials</div><div class="kpi-value">{{ (int) ($summary['total_trials'] ?? 0) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Conversão</div><div class="kpi-value text-success">{{ number_format((float) ($dashboard['conversion_rate_pct'] ?? 0), 1) }}%</div></div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Não convertidos</div><div class="kpi-value text-warning">{{ (int) ($summary['not_converted'] ?? 0) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Expirado sem converter</div><div class="kpi-value text-danger">{{ (int) ($summary['expired_not_converted'] ?? 0) }}</div></div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Uso médio</div><div class="kpi-value">{{ number_format((float) ($dashboard['avg_consumed_pct'] ?? 0), 1) }}%</div></div></div>
        </div>
        <div class="col-6 col-xl-2">
            <div class="card trial-kpi-card h-100"><div class="card-body"><div class="kpi-label">Trials 7d</div><div class="kpi-value">{{ (int) ($dashboard['started_last_7d'] ?? 0) }}</div></div></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-lg-8">
                    <form method="GET" action="{{ route('admin.commercial.trials.index') }}" class="row g-2">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="q" value="{{ $search }}" placeholder="Buscar por nome, e-mail ou device_id">
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="status">
                                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Todos</option>
                                <option value="not_converted" {{ $status === 'not_converted' ? 'selected' : '' }}>Não convertidos</option>
                                <option value="expired_not_converted" {{ $status === 'expired_not_converted' ? 'selected' : '' }}>Expirados sem conversão</option>
                                <option value="converted" {{ $status === 'converted' ? 'selected' : '' }}>Convertidos</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button class="btn btn-primary" type="submit">Filtrar</button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-4">
                    <div class="p-3 rounded border h-100">
                        <div class="small text-muted mb-2">Leitura rápida</div>
                        <div class="small">Uso médio convertidos: <strong>{{ number_format((float) ($dashboard['avg_consumed_pct_converted'] ?? 0), 1) }}%</strong></div>
                        <div class="small">Uso médio não convertidos: <strong>{{ number_format((float) ($dashboard['avg_consumed_pct_not_converted'] ?? 0), 1) }}%</strong></div>
                        <div class="small">Convertidos entre trials iniciados nos últimos 7 dias: <strong>{{ (int) ($dashboard['converted_from_last_7d'] ?? 0) }}</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.commercial.trials.notify') }}" id="trial-bulk-form">
        @csrf
        <input type="hidden" name="title" id="bulk-title-input" value="Seu trial de 50GB está ativo no NPShop">
        <input type="hidden" name="message" id="bulk-message-input" value="Você recebeu trial de 50GB por tempo limitado. Aproveite agora e escolha seu plano premium para manter acesso e velocidade.">
        <input type="hidden" name="action_url" id="bulk-action-url-input" value="{{ route('donate.public', [], false) }}">

        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="select-all-visible">Selecionar visíveis</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="clear-all-visible">Limpar seleção</button>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#trialNotifyModal">Notificar selecionados</button>
                <span class="small text-muted">Selecionados: <strong id="selected-counter">0</strong></span>
            </div>
        </div>

        <div class="card trial-desktop-table">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th></th>
                            <th>Prioridade</th>
                            <th>Usuário</th>
                            <th>Contato</th>
                            <th>Device</th>
                            <th>Trial</th>
                            <th>Uso</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php
                                $isNotConverted = !$row->converted;
                                $startLabel = $row->trial_started_at ? $row->trial_started_at->format('d/m H:i') : '-';
                                $expireLabel = $row->trial_expires_at ? $row->trial_expires_at->format('d/m H:i') : '-';
                            @endphp
                            <tr>
                                <td>
                                    @if($isNotConverted)
                                        <input class="form-check-input trial-row-select trial-user-select" type="checkbox" name="selected_user_ids[]" value="{{ (int) $row->user_id }}">
                                    @endif
                                </td>
                                <td>
                                    @if((int) $row->conversion_priority >= 3)
                                        <span class="badge bg-danger">Alta</span>
                                    @elseif((int) $row->conversion_priority === 2)
                                        <span class="badge bg-warning text-dark">Média</span>
                                    @else
                                        <span class="badge bg-success">Baixa</span>
                                    @endif
                                </td>
                                <td>{{ $row->user_name ?: ('Usuário #' . (int) $row->user_id) }}</td>
                                <td>{{ $row->user_email ?: '-' }}</td>
                                <td><code>{{ $row->device_id ?: '-' }}</code></td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge bg-light text-dark trial-badge-date">Início: {{ $startLabel }}</span>
                                        <span class="badge {{ $row->expired ? 'bg-danger' : 'bg-info text-dark' }} trial-badge-date">Expira: {{ $expireLabel }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div><strong>{{ number_format((int) $row->consumed_pct, 0) }}%</strong></div>
                                    <small class="text-muted">{{ number_format(((int) $row->consumed_bytes) / (1024 ** 3), 2) }} GB usados</small>
                                </td>
                                <td>
                                    @if($row->converted)
                                        <span class="badge bg-success">Convertido</span>
                                    @elseif($row->expired)
                                        <span class="badge bg-danger">Expirado sem conversão</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Em trial</span>
                                    @endif
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.users.show', ['id' => $row->user_id, 'section' => 'donations']) }}">Abrir usuário</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">Nenhum trial encontrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trial-mobile-cards">
            @forelse($rows as $row)
                @php
                    $isNotConverted = !$row->converted;
                @endphp
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-bold">{{ $row->user_name ?: ('Usuário #' . (int) $row->user_id) }}</div>
                                <div class="small text-muted">{{ $row->user_email ?: '-' }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if($isNotConverted)
                                    <input class="form-check-input trial-row-select trial-user-select" type="checkbox" name="selected_user_ids[]" value="{{ (int) $row->user_id }}">
                                @endif
                                @if((int) $row->conversion_priority >= 3)
                                    <span class="badge bg-danger">Alta</span>
                                @elseif((int) $row->conversion_priority === 2)
                                    <span class="badge bg-warning text-dark">Média</span>
                                @else
                                    <span class="badge bg-success">Baixa</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="trial-user-chip">Device: <code>{{ $row->device_id ?: '-' }}</code></span>
                            <span class="trial-user-chip">Uso: {{ number_format((int) $row->consumed_pct, 0) }}%</span>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mb-2">
                            <span class="badge bg-light text-dark">Início: {{ $row->trial_started_at ? $row->trial_started_at->format('d/m H:i') : '-' }}</span>
                            <span class="badge {{ $row->expired ? 'bg-danger' : 'bg-info text-dark' }}">Expira: {{ $row->trial_expires_at ? $row->trial_expires_at->format('d/m H:i') : '-' }}</span>
                            @if($row->converted)
                                <span class="badge bg-success">Convertido</span>
                            @elseif($row->expired)
                                <span class="badge bg-danger">Expirado sem conversão</span>
                            @else
                                <span class="badge bg-warning text-dark">Em trial</span>
                            @endif
                        </div>

                        <a class="btn btn-sm btn-outline-primary w-100" href="{{ route('admin.users.show', ['id' => $row->user_id, 'section' => 'donations']) }}">Abrir usuário</a>
                    </div>
                </div>
            @empty
                <div class="card"><div class="card-body text-center text-muted py-4">Nenhum trial encontrado.</div></div>
            @endforelse
        </div>
    </form>
</div>

<div class="modal fade" id="trialNotifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Notificar usuários de trial</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2">Esta ação envia notificação in-app + push para usuários selecionados.</div>
                <div class="mb-2"><strong>Selecionados:</strong> <span id="selected-counter-modal">0</span></div>
                <div class="mb-2">
                    <label class="form-label">Título</label>
                    <input type="text" class="form-control" id="notify-title" value="Seu trial de 50GB está ativo no NPShop">
                </div>
                <div class="mb-2">
                    <label class="form-label">Mensagem</label>
                    <textarea class="form-control" id="notify-message" rows="3">Você recebeu trial de 50GB por tempo limitado. Aproveite agora e escolha seu plano premium para manter acesso e velocidade.</textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label">URL de ação</label>
                    <input type="url" class="form-control" id="notify-action-url" value="{{ route('donate.public', [], false) }}">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="submit-bulk-notify">Enviar notificação</button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('trial-bulk-form');
        if (!form) return;

        const checkboxes = () => Array.from(document.querySelectorAll('.trial-user-select'));
        const selectedCounter = document.getElementById('selected-counter');
        const selectedCounterModal = document.getElementById('selected-counter-modal');
        const selectAllBtn = document.getElementById('select-all-visible');
        const clearAllBtn = document.getElementById('clear-all-visible');
        const submitBtn = document.getElementById('submit-bulk-notify');

        const hiddenTitle = document.getElementById('bulk-title-input');
        const hiddenMessage = document.getElementById('bulk-message-input');
        const hiddenActionUrl = document.getElementById('bulk-action-url-input');
        const modalTitle = document.getElementById('notify-title');
        const modalMessage = document.getElementById('notify-message');
        const modalActionUrl = document.getElementById('notify-action-url');

        function updateCounter() {
            const selected = checkboxes().filter(cb => cb.checked).length;
            if (selectedCounter) selectedCounter.textContent = String(selected);
            if (selectedCounterModal) selectedCounterModal.textContent = String(selected);
        }

        document.addEventListener('change', function (event) {
            if (event.target && event.target.classList.contains('trial-user-select')) {
                updateCounter();
            }
        });

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                checkboxes().forEach(cb => { cb.checked = true; });
                updateCounter();
            });
        }

        if (clearAllBtn) {
            clearAllBtn.addEventListener('click', function () {
                checkboxes().forEach(cb => { cb.checked = false; });
                updateCounter();
            });
        }

        if (submitBtn) {
            submitBtn.addEventListener('click', function () {
                const selected = checkboxes().filter(cb => cb.checked).length;
                if (selected <= 0) {
                    alert('Selecione pelo menos um usuário.');
                    return;
                }

                hiddenTitle.value = (modalTitle?.value || '').trim();
                hiddenMessage.value = (modalMessage?.value || '').trim();
                hiddenActionUrl.value = (modalActionUrl?.value || '').trim();
                if (!hiddenTitle.value || !hiddenMessage.value) {
                    alert('Preencha título e mensagem.');
                    return;
                }

                form.submit();
            });
        }

        updateCounter();
    })();
</script>
@endsection

