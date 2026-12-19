@extends('layouts.admin')

@section('title', 'Gerenciamento de Relays (Docker)')

@section('content')
<div class="container-fluid">
    <h2 class="mb-4">NPShop Online - Orquestrador de Relays</h2>

    <div class="row">
        <!-- Estatísticas Gerais -->
        <div class="col-md-3">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Salas Ativas</h5>
                    <p class="card-text display-4">{{ $activeRoomsCount }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Players Online (Redis)</h5>
                    <p class="card-text display-4">{{ $totalPlayers }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de Relays / Salas -->
    <div class="card">
        <div class="card-header border-bottom">
            <h5 class="mb-0">Instâncias de Relay (Docker)</h5>
        </div>
        <div class="card-body p-0">
            <table class="table table-striped table-hover mb-0">
                <thead>
                    <tr>
                        <th>Sala (Room)</th>
                        <th>Host:Port</th>
                        <th>Players</th>
                        <th>Container ID</th>
                        <th>Status</th>
                        <th>Uptime</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($relays as $relay)
                    <tr>
                        <td><strong>{{ $relay->room_code }}</strong><br><small class="text-muted">{{ $relay->game_id ?? 'Qualquer' }}</small></td>
                        <td>{{ $relay->public_host }}:{{ $relay->public_port }}</td>
                        <td>{{ $relay->current_players }} / {{ $relay->max_players }}</td>
                        <td><code>{{ substr($relay->docker_container_id, 0, 12) }}</code></td>
                        <td>
                            @if($relay->status === 'running')
                                <span class="badge bg-success">Rodando</span>
                            @else
                                <span class="badge bg-secondary">{{ $relay->status }}</span>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($relay->started_at)->diffForHumans() }}</td>
                        <td>
                            <form action="{{ route('admin.ldn-relay.destroy', $relay->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" onclick="return confirm('Derrubar este container?')">Matar Relay</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Nenhum relay dinâmico ativo no momento.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
