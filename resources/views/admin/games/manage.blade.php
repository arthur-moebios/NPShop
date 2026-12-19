@extends('layouts.admin')

@section('title')
    {{ __('Gestão de Jogos') }}
@endsection

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a> / {{ __('Gestão de Jogos') }}
@endsection

@section('content')
<div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h4 class="mb-1">{{ __('Gestão Completa de Jogos') }}</h4>
                <p class="text-muted mb-0">{{ __('Filtre, audite provider e execute verificação manual de arquivo.') }}</p>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">{{ __('Voltar') }}</a>
        </div>

        <form method="GET" action="{{ route('admin.games.manage') }}" class="row g-2">
            <div class="col-md-6">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Título, TitleID ou nome de arquivo">
            </div>
            <div class="col-md-2">
                <select name="provider" class="form-select">
                    <option value="">Provider</option>
                    @foreach(['google','onedrive','b2'] as $p)
                        <option value="{{ $p }}" @selected(($filters['provider'] ?? '') === $p)>{{ strtoupper($p) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Status</option>
                    @foreach(['active','pending','processing','failed','deleted'] as $st)
                        <option value="{{ $st }}" @selected(($filters['status'] ?? '') === $st)>{{ strtoupper($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary">{{ __('Filtrar') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm" style="border-radius: 14px;">
    <div class="card-body p-0">
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Jogo</th>
                    <th>Dono</th>
                    <th>Provider</th>
                    <th>Status</th>
                    <th>TitleID</th>
                    <th class="text-end">Ações</th>
                </tr>
                </thead>
                <tbody>
                @forelse($games as $game)
                    <tr>
                        <td>#{{ $game->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $game->title ?: __('Sem título') }}</div>
                            <div class="small text-muted">{{ $game->filename ?: '-' }}</div>
                        </td>
                        <td>
                            <div>{{ $game->user->name ?? '-' }}</div>
                            <div class="small text-muted">{{ $game->user->email ?? '-' }}</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ strtoupper($game->storage_provider ?: '-') }}</span></td>
                        <td><span class="badge bg-secondary">{{ strtoupper($game->status ?: '-') }}</span></td>
                        <td><code>{{ $game->titleid ?: '-' }}</code></td>
                        <td class="text-end">
                            @if(strtolower((string)$game->storage_provider) === 'b2')
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-success js-quick-premium"
                                    data-game-title="{{ $game->title ?: ($game->filename ?: ('Game #' . $game->id)) }}"
                                >
                                    Notificar Premium
                                </button>
                            @endif
                            <form action="{{ route('admin.games.verify-provider', $game->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">Verificar Provider</button>
                            </form>
                            @if($game->user_id)
                                <a href="{{ route('admin.users.show', ['id' => $game->user_id, 'section' => 'games']) }}" class="btn btn-sm btn-outline-secondary">Abrir Dono</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Nenhum jogo encontrado.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-md-none p-3">
            @forelse($games as $game)
                <div class="border rounded-3 p-3 mb-3 bg-white">
                    <div class="d-flex justify-content-between align-items-start mb-2 gap-2">
                        <div>
                            <div class="fw-bold">{{ $game->title ?: __('Sem título') }}</div>
                            <div class="small text-muted">#{{ $game->id }} • {{ $game->filename ?: '-' }}</div>
                        </div>
                        <span class="badge bg-light text-dark border">{{ strtoupper($game->storage_provider ?: '-') }}</span>
                    </div>
                    <div class="small mb-1"><strong>Dono:</strong> {{ $game->user->name ?? '-' }}</div>
                    <div class="small mb-3"><strong>TitleID:</strong> <code>{{ $game->titleid ?: '-' }}</code></div>
                    <div class="d-flex gap-2">
                        @if(strtolower((string)$game->storage_provider) === 'b2')
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-success flex-fill js-quick-premium"
                                data-game-title="{{ $game->title ?: ($game->filename ?: ('Game #' . $game->id)) }}"
                            >
                                Notificar
                            </button>
                        @endif
                        <form action="{{ route('admin.games.verify-provider', $game->id) }}" method="POST" class="flex-fill">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Verificar</button>
                        </form>
                        @if($game->user_id)
                            <a href="{{ route('admin.users.show', ['id' => $game->user_id, 'section' => 'games']) }}" class="btn btn-sm btn-outline-secondary flex-fill">Dono</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-muted">Nenhum jogo encontrado.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="mt-3">
    {{ $games->links() }}
</div>

@include('partials.progress_modal')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const buttons = document.querySelectorAll('.js-quick-premium');
    if (!buttons.length) return;

    function normalizePremiumGameTitle(rawTitle) {
        let title = String(rawTitle || '').trim();

        // Remove prefixos de card/lista do tipo "#123 • Nome..."
        title = title.replace(/^#\d+\s*[•\-]\s*/u, '');
        // Remove extensão do arquivo
        title = title.replace(/\.(nsp|nsz|xci|xcz|zip|rar)$/i, '');
        // Remove TitleID entre colchetes/parênteses
        title = title.replace(/[\[\(]\s*[0-9A-F]{16}\s*[\]\)]/gi, '');
        // Remove versão entre colchetes/parênteses
        title = title.replace(/[\[\(]\s*v\d+\s*[\]\)]/gi, '');
        // Remove metadados remanescentes
        title = title.replace(/\btitleid\s*:?\s*[0-9A-F]{16}\b/gi, '');
        title = title.replace(/\bv\d+\b/gi, '');
        title = title.replace(/\s+/g, ' ').trim();
        title = title.replace(/[\-_.\s]+$/g, '').trim();

        if (!title) {
            title = 'Novo jogo';
        }

        if (!/\bswitch\b/i.test(title)) {
            title += ' - Switch';
        }

        return title;
    }

    async function sendPremiumNotification(gameTitle) {
        const cleanTitle = normalizePremiumGameTitle(gameTitle);
        const payload = new FormData();
        payload.append('type', 'library');
        payload.append('title', 'Novo jogo disponível na biblioteca premium');
        payload.append('message', cleanTitle);
        payload.append('action_url', '{{ url('/community/premium') }}');
        payload.append('route_name', 'shares.premium');
        payload.append('_token', '{{ csrf_token() }}');

        const response = await fetch('{{ route('admin.push.broadcast') }}', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Accept': 'application/json'},
            body: payload
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || !data.job_id) {
            throw new Error(data.message || 'Falha ao iniciar envio da notificação.');
        }

        return data;
    }

    buttons.forEach((btn) => {
        btn.addEventListener('click', async function () {
            const gameTitle = (btn.getAttribute('data-game-title') || '').trim() || 'Novo jogo';
            btn.disabled = true;
            const oldLabel = btn.textContent;
            btn.textContent = 'Enviando...';

            try {
                const data = await sendPremiumNotification(gameTitle);
                toastr.success(data.message || 'Notificação iniciada em background.');
                if (window.NPS?.startOrResumePolling) {
                    window.NPS.startOrResumePolling(data.job_id);
                }
            } catch (err) {
                toastr.error(err.message || 'Erro ao enviar notificação.');
            } finally {
                btn.disabled = false;
                btn.textContent = oldLabel;
            }
        });
    });
});
</script>
@endsection
