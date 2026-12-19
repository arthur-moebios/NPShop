    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h5 class="fw-bold mb-1">Worker UDP</h5>
                    <div class="text-muted small">Comando: <code>php artisan ldn-relay:serve</code></div>
                    <div class="text-muted small">Controle: {{ $controlModeLabel }}</div>
                </div>
                <div>
                    @if($runtime)
                        <span class="badge {{ $isRuntimeOnline ? 'bg-success' : 'bg-secondary' }}">
                            {{ $isRuntimeOnline ? 'ONLINE' : 'OFFLINE' }}
                        </span>
                    @else
                        <span class="badge bg-secondary">NAO INICIADO</span>
                    @endif
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <form method="POST" action="{{ route('admin.switch-ldn-relay.server.start') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success" {{ $isRuntimeOnline ? 'disabled' : '' }}>Iniciar servidor</button>
                </form>
                <form method="POST" action="{{ route('admin.switch-ldn-relay.server.stop') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger" {{ !$isRuntimeOnline ? 'disabled' : '' }}>Parar servidor</button>
                </form>
                <form method="POST" action="{{ route('admin.switch-ldn-relay.server.restart') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">Reiniciar servidor</button>
                </form>
            </div>
            @if($runtime)
                <div class="row mt-3 g-2">
                    <div class="col-md-3">
                        <small class="text-muted d-block">Bind</small>
                        <strong>{{ $runtime->bind_host ?: '-' }}:{{ $runtime->bind_port ?: '-' }}</strong>
                    </div>
                    <div class="col-md-2">
                        <small class="text-muted d-block">PID</small>
                        <strong>{{ $runtime->pid ?: '-' }}</strong>
                    </div>
                    <div class="col-md-2">
                        <small class="text-muted d-block">Pacotes IN</small>
                        <strong>{{ number_format((int) $runtime->packets_in) }}</strong>
                    </div>
                    <div class="col-md-2">
                        <small class="text-muted d-block">Pacotes OUT</small>
                        <strong>{{ number_format((int) $runtime->packets_out) }}</strong>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block">Ultimo heartbeat</small>
                        <strong>{{ optional($runtime->last_heartbeat_at)?->diffForHumans() ?: '-' }}</strong>
                    </div>
                </div>
                @if($runtime->last_error)
                    <div class="alert alert-warning mt-3 mb-0 py-2">
                        <small class="fw-semibold">Ultimo erro:</small>
                        <small>{{ $runtime->last_error }}</small>
                    </div>
                @endif
                <div class="mt-2">
                    <small class="text-muted">
                        Online se heartbeat dentro de {{ $runtimeOnlineWindowSeconds }}s.
                    </small>
                </div>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted mb-2">Sessoes abertas</h6>
                    <div class="display-6 fw-bold">{{ number_format($openSessionsCount) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted mb-2">Pacotes ativos</h6>
                    <div class="display-6 fw-bold">{{ number_format($queuedPackets) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="text-uppercase text-muted mb-2">Pacotes expirados</h6>
                    <div class="display-6 fw-bold">{{ number_format($expiredPackets) }}</div>
                    <form method="POST" action="{{ route('admin.switch-ldn-relay.purge-expired') }}" class="mt-3">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">Limpar expirados</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Sessoes Relay</h5>
                    <div class="table-responsive ldn-table-wrap">
                        <table class="table align-middle ldn-table">
                            <thead>
                            <tr>
                                <th>ID</th>
                                <th>Room</th>
                                <th>Game</th>
                                <th>Host</th>
                                <th>Membros</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($relaySessionsOpen as $session)
                                <tr>
                                    <td>{{ $session->id }}</td>
                                    <td>{{ $session->room_code }}</td>
                                    <td><code>{{ $session->game_id }}</code></td>
                                    <td>
                                        <div>{{ $session->hostDevice?->console_name ?: ($session->hostNode?->nickname ?: '-') }}</div>
                                        <small class="text-muted d-block">{{ $session->hostNode?->console_id ?: '-' }}</small>
                                        @if($session->hostOwner)
                                            <a href="{{ route('admin.users.show', ['id' => $session->hostOwner->id, 'section' => 'account']) }}" class="small">
                                                {{ $session->hostOwner->name ?: $session->hostOwner->username ?: ('User #' . $session->hostOwner->id) }} - #{{ $session->hostOwner->id }}
                                            </a>
                                        @else
                                            <small class="text-muted">Dono nao identificado</small>
                                        @endif
                                    </td>
                                    <td>{{ $session->members_count }}/{{ $session->max_peers }}</td>
                                    <td>
                                        <span class="badge bg-success">
                                            {{ $session->status }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('admin.switch-ldn-relay.close-session', $session) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Encerrar</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Nenhuma sessao relay aberta.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="ldn-mobile-cards mt-3">
                        @forelse($relaySessionsOpen as $session)
                            <div class="card border mb-3">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="small text-muted">Sessão #{{ $session->id }}</div>
                                            <div class="fw-semibold">{{ $session->room_code }}</div>
                                        </div>
                                        <span class="badge bg-success">{{ $session->status }}</span>
                                    </div>

                                    <div class="row g-2 small mb-2">
                                        <div class="col-6">
                                            <div class="text-muted">Game</div>
                                            <code>{{ $session->game_id }}</code>
                                        </div>
                                        <div class="col-6">
                                            <div class="text-muted">Membros</div>
                                            <span>{{ $session->members_count }}/{{ $session->max_peers }}</span>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <div class="small text-muted">Host</div>
                                        <div>{{ $session->hostDevice?->console_name ?: ($session->hostNode?->nickname ?: '-') }}</div>
                                        <small class="text-muted d-block">{{ $session->hostNode?->console_id ?: '-' }}</small>
                                        @if($session->hostOwner)
                                            <a href="{{ route('admin.users.show', ['id' => $session->hostOwner->id, 'section' => 'account']) }}" class="small">
                                                {{ $session->hostOwner->name ?: $session->hostOwner->username ?: ('User #' . $session->hostOwner->id) }} - #{{ $session->hostOwner->id }}
                                            </a>
                                        @else
                                            <small class="text-muted">Dono nao identificado</small>
                                        @endif
                                    </div>

                                    <form method="POST" action="{{ route('admin.switch-ldn-relay.close-session', $session) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning w-100">Encerrar</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">Nenhuma sessao relay aberta.</div>
                        @endforelse
                    </div>

                    <details class="mt-3">
                        <summary class="small text-muted" style="cursor:pointer;">
                            Relatorio de sessoes fechadas ({{ number_format($relaySessionsClosed->count()) }})
                        </summary>
                        <div class="table-responsive ldn-table-wrap mt-2">
                            <table class="table align-middle table-sm ldn-table">
                                <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Room</th>
                                    <th>Game</th>
                                    <th>Host</th>
                                    <th>Membros</th>
                                    <th>Status</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($relaySessionsClosed as $session)
                                    <tr>
                                        <td>{{ $session->id }}</td>
                                        <td>{{ $session->room_code }}</td>
                                        <td><code>{{ $session->game_id }}</code></td>
                                        <td>
                                            <div>{{ $session->hostDevice?->console_name ?: ($session->hostNode?->nickname ?: '-') }}</div>
                                            <small class="text-muted d-block">{{ $session->hostNode?->console_id ?: '-' }}</small>
                                            @if($session->hostOwner)
                                                <a href="{{ route('admin.users.show', ['id' => $session->hostOwner->id, 'section' => 'account']) }}" class="small">
                                                    {{ $session->hostOwner->name ?: $session->hostOwner->username ?: ('User #' . $session->hostOwner->id) }} - #{{ $session->hostOwner->id }}
                                                </a>
                                            @else
                                                <small class="text-muted">Dono nao identificado</small>
                                            @endif
                                        </td>
                                        <td>{{ $session->members_count }}/{{ $session->max_peers }}</td>
                                        <td><span class="badge bg-secondary">{{ $session->status }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-3">Nenhuma sessao fechada.</td>
                                    </tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="ldn-mobile-cards mt-3">
                            @forelse($relaySessionsClosed as $session)
                                <div class="card border mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <div class="small text-muted">Sessão #{{ $session->id }}</div>
                                                <div class="fw-semibold">{{ $session->room_code }}</div>
                                            </div>
                                            <span class="badge bg-secondary">{{ $session->status }}</span>
                                        </div>

                                        <div class="row g-2 small mb-2">
                                            <div class="col-6">
                                                <div class="text-muted">Game</div>
                                                <code>{{ $session->game_id }}</code>
                                            </div>
                                            <div class="col-6">
                                                <div class="text-muted">Membros</div>
                                                <span>{{ $session->members_count }}/{{ $session->max_peers }}</span>
                                            </div>
                                        </div>

                                        <div class="small text-muted">Host</div>
                                        <div>{{ $session->hostDevice?->console_name ?: ($session->hostNode?->nickname ?: '-') }}</div>
                                        <small class="text-muted d-block">{{ $session->hostNode?->console_id ?: '-' }}</small>
                                        @if($session->hostOwner)
                                            <a href="{{ route('admin.users.show', ['id' => $session->hostOwner->id, 'section' => 'account']) }}" class="small">
                                                {{ $session->hostOwner->name ?: $session->hostOwner->username ?: ('User #' . $session->hostOwner->id) }} - #{{ $session->hostOwner->id }}
                                            </a>
                                        @else
                                            <small class="text-muted">Dono nao identificado</small>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted py-3">Nenhuma sessao fechada.</div>
                            @endforelse
                        </div>
                    </details>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">Nós ativos ({{ $activityWindowSeconds }}s)</h5>
                    <div class="table-responsive ldn-table-wrap">
                        <table class="table align-middle ldn-table">
                            <thead>
                            <tr>
                                <th>Console</th>
                                <th>Device ID</th>
                                <th>Dono</th>
                                <th>IP:Porta</th>
                                <th>Ultimo heartbeat</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($activeNodes as $node)
                                <tr>
                                    <td>{{ $node->nodeDevice?->console_name ?: ($node->nickname ?: '-') }}</td>
                                    <td><code>{{ $node->console_id }}</code></td>
                                    <td>
                                        @if($node->nodeOwner)
                                            <a href="{{ route('admin.users.show', ['id' => $node->nodeOwner->id, 'section' => 'account']) }}" class="small">
                                                {{ $node->nodeOwner->name ?: $node->nodeOwner->username ?: ('User #' . $node->nodeOwner->id) }} - #{{ $node->nodeOwner->id }}
                                            </a>
                                        @else
                                            <small class="text-muted">Dono nao identificado</small>
                                        @endif
                                    </td>
                                    <td>{{ $node->last_ip ?: '-' }}{{ $node->last_port ? ':' . $node->last_port : '' }}</td>
                                    <td>{{ optional($node->last_seen_at)?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Nenhum no ativo.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="ldn-mobile-cards mt-3">
                        @forelse($activeNodes as $node)
                            <div class="card border mb-3">
                                <div class="card-body">
                                    <div class="mb-2">
                                        <div class="small text-muted">Console</div>
                                        <div>{{ $node->nodeDevice?->console_name ?: ($node->nickname ?: '-') }}</div>
                                        <code class="small">{{ $node->console_id }}</code>
                                    </div>

                                    <div class="mb-2">
                                        <div class="small text-muted">Dono</div>
                                        @if($node->nodeOwner)
                                            <a href="{{ route('admin.users.show', ['id' => $node->nodeOwner->id, 'section' => 'account']) }}" class="small">
                                                {{ $node->nodeOwner->name ?: $node->nodeOwner->username ?: ('User #' . $node->nodeOwner->id) }} - #{{ $node->nodeOwner->id }}
                                            </a>
                                        @else
                                            <small class="text-muted">Dono nao identificado</small>
                                        @endif
                                    </div>

                                    <div class="row g-2 small">
                                        <div class="col-6">
                                            <div class="text-muted">IP:Porta</div>
                                            <span>{{ $node->last_ip ?: '-' }}{{ $node->last_port ? ':' . $node->last_port : '' }}</span>
                                        </div>
                                        <div class="col-6">
                                            <div class="text-muted">Heartbeat</div>
                                            <span>{{ optional($node->last_seen_at)?->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4">Nenhum no ativo.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
