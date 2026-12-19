@extends('layouts.admin')

@section('title', 'Relay Assignments')
@section('breadcrumb', 'Relay Assignments')

@push('styles')
<style>
    .relay-assignment-table-wrap {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .relay-assignment-table {
        min-width: 1080px;
        margin-bottom: 0;
    }

    .relay-assignment-cards {
        display: none;
    }

    @media (max-width: 767.98px) {
        .relay-assignment-table-wrap {
            display: none;
        }

        .relay-assignment-cards {
            display: block;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Control Plane - Relay Assignment</h5>
            <form method="POST" action="{{ route('admin.support.relay-assignments.upsert') }}" id="relay-assignment-form">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-6 col-lg-5 position-relative">
                        <label class="form-label mb-1">Usuário</label>
                        <input type="hidden" name="host_user_id" id="host_user_id" value="{{ old('host_user_id') }}">
                        <input type="text" id="host_user_picker_input" class="form-control" placeholder="Pesquisar por nome, email ou ID" autocomplete="off" required>
                        <div id="host_user_picker_list" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1050; max-height: 260px; overflow-y: auto;"></div>
                    </div>
                    <div class="col-md-6 col-lg-4">
                        <label class="form-label mb-1">Device</label>
                        <select name="host_device_id" id="host_device_id" class="form-select" required>
                            <option value="">Selecione um usuário primeiro</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-lg-3">
                        <label class="form-label mb-1">Ação</label>
                        <select name="action" class="form-select" required>
                            @foreach($actions as $action)
                                <option value="{{ $action }}" {{ old('action', 'idle') === $action ? 'selected' : '' }}>{{ $action }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row g-3 align-items-end mt-1">
                    <div class="col-md-6 col-lg-5 position-relative">
                        <label class="form-label mb-1">Jogo (base)</label>
                        <input type="hidden" name="game_id" id="game_id" value="{{ old('game_id') }}">
                        <input type="text" id="game_picker_input" class="form-control" placeholder="Pesquisar jogo base por nome ou ID" autocomplete="off">
                        <div id="game_picker_list" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1050; max-height: 260px; overflow-y: auto;"></div>
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label mb-1">ROOM</label>
                        <input type="text" name="room_code" class="form-control" maxlength="32" placeholder="ROOM123" value="{{ old('room_code') }}">
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label mb-1">Session ID (opcional)</label>
                        <input type="number" name="session_id" min="1" class="form-control" placeholder="Deixe vazio se nao souber" value="{{ old('session_id') }}">
                    </div>
                    <div class="col-md-3 col-lg-2">
                        <label class="form-label mb-1">TTL (segundos)</label>
                        <input type="number" name="ttl_seconds" min="1" max="604800" class="form-control" value="{{ old('ttl_seconds', 3600) }}">
                    </div>
                    <div class="col-md-3 col-lg-1">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="enabled" name="enabled" {{ old('enabled', '1') ? 'checked' : '' }}>
                            <label class="form-check-label" for="enabled">Ativo</label>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-1">
                    <div class="col-12">
                        <label class="form-label mb-1">Policy JSON (opcional)</label>
                        <textarea name="policy_json" class="form-control" rows="3" placeholder='{"mode":"test"}'>{{ old('policy_json') }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary w-100">Salvar Assignment</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-bold mb-3">Assignments recentes</h5>
            <div class="table-responsive relay-assignment-table-wrap">
                <table class="table align-middle relay-assignment-table">
                    <thead>
                    <tr>
                        <th>Console</th>
                        <th>Usuário</th>
                        <th>Ação</th>
                        <th>Game</th>
                        <th>Room</th>
                        <th>Session</th>
                        <th>Version</th>
                        <th>Enabled</th>
                        <th>Expires</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td><code>{{ $assignment->console_id }}</code></td>
                            <td>{{ $assignment->user?->name ?: '-' }}<br><small class="text-muted">{{ $assignment->user?->email ?: '-' }}</small></td>
                            <td><span class="badge bg-secondary">{{ $assignment->action }}</span></td>
                            <td><code>{{ $assignment->game_id ?: '-' }}</code></td>
                            <td>{{ $assignment->room_code ?: '-' }}</td>
                            <td>{{ $assignment->session_id ?: '-' }}</td>
                            <td>{{ $assignment->version }}</td>
                            <td>{!! $assignment->enabled ? '<span class="badge bg-success">true</span>' : '<span class="badge bg-danger">false</span>' !!}</td>
                            <td>{{ optional($assignment->expires_at)?->format('d/m H:i') ?: '-' }}</td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.support.relay-assignments.clear') }}">
                                    @csrf
                                    <input type="hidden" name="host_device_id" value="{{ $assignment->console_id }}">
                                    <button type="submit" class="btn btn-sm btn-outline-warning">Idle</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Nenhum assignment encontrado.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="relay-assignment-cards mt-3">
                @forelse($assignments as $assignment)
                    <div class="card border mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-muted">Console</div>
                                    <code class="small">{{ $assignment->console_id }}</code>
                                </div>
                                <span class="badge bg-secondary">{{ $assignment->action }}</span>
                            </div>

                            <div class="mb-2">
                                <div class="small text-muted">Usuário</div>
                                <div>{{ $assignment->user?->name ?: '-' }}</div>
                                <small class="text-muted">{{ $assignment->user?->email ?: '-' }}</small>
                            </div>

                            <div class="row g-2 small mb-2">
                                <div class="col-6">
                                    <div class="text-muted">Game</div>
                                    <code>{{ $assignment->game_id ?: '-' }}</code>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Room</div>
                                    <span>{{ $assignment->room_code ?: '-' }}</span>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Session</div>
                                    <span>{{ $assignment->session_id ?: '-' }}</span>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Version</div>
                                    <span>{{ $assignment->version }}</span>
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Enabled</div>
                                    {!! $assignment->enabled ? '<span class="badge bg-success">true</span>' : '<span class="badge bg-danger">false</span>' !!}
                                </div>
                                <div class="col-6">
                                    <div class="text-muted">Expires</div>
                                    <span>{{ optional($assignment->expires_at)?->format('d/m H:i') ?: '-' }}</span>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.support.relay-assignments.clear') }}">
                                @csrf
                                <input type="hidden" name="host_device_id" value="{{ $assignment->console_id }}">
                                <button type="submit" class="btn btn-sm btn-outline-warning w-100">Idle</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4">Nenhum assignment encontrado.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('script-page')
<script>
    (function () {
        const formEl = document.getElementById('relay-assignment-form');
        if (!formEl) {
            return;
        }

        const hostDevicesByUser = @json($hostDevicesByUser);
        const userHidden = document.getElementById('host_user_id');
        const userInput = document.getElementById('host_user_picker_input');
        const userList = document.getElementById('host_user_picker_list');
        const deviceSelect = document.getElementById('host_device_id');
        const gameHidden = document.getElementById('game_id');
        const gameInput = document.getElementById('game_picker_input');
        const gameList = document.getElementById('game_picker_list');
        const oldUserId = String(@json(old('host_user_id')) || '');
        const oldDeviceId = @json(old('host_device_id'));
        const oldGameId = @json(old('game_id'));
        const gameSearchUrl = @json(route('admin.support.relay-assignments.games.search'));

        const hostUserItems = @json($hostUsers->map(function ($hostUser) {
            $label = trim((string) ($hostUser->name ?: ('User #' . $hostUser->id)));
            $email = trim((string) ($hostUser->email ?: 'sem-email'));

            return [
                'value' => (string) $hostUser->id,
                'label' => "{$label} - {$email} - #{$hostUser->id}",
            ];
        })->values());

        const gameSeedItems = @json($gameOptions->take(150)->map(fn ($game) => [
            'value' => (string) ($game['game_id'] ?? ''),
            'label' => trim((string) (($game['name'] ?? '') . ' (' . ($game['game_id'] ?? '') . ')')),
        ])->values());

        let oldDeviceApplied = false;
        let gameSearchTimer = null;

        function renderPickerResults(listEl, items, onSelect) {
            listEl.innerHTML = '';

            if (!items.length) {
                const empty = document.createElement('div');
                empty.className = 'list-group-item text-muted small';
                empty.textContent = 'Nenhum resultado';
                listEl.appendChild(empty);
                listEl.classList.remove('d-none');
                return;
            }

            items.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'list-group-item list-group-item-action';
                btn.textContent = item.label;
                btn.addEventListener('click', () => onSelect(item));
                listEl.appendChild(btn);
            });

            listEl.classList.remove('d-none');
        }

        function closePicker(listEl) {
            listEl.classList.add('d-none');
        }

        function rebuildDeviceOptions() {
            const selectedUserId = String(userHidden.value || '');
            const devices = hostDevicesByUser[selectedUserId] || [];

            deviceSelect.innerHTML = '';

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = devices.length > 0 ? 'Selecione um device' : 'Nenhum device aprovado para este usuário';
            deviceSelect.appendChild(placeholder);

            devices.forEach((device) => {
                const opt = document.createElement('option');
                opt.value = device.device_id;
                opt.textContent = `${device.console_name} (${device.device_id})`;
                if (!oldDeviceApplied && oldDeviceId && String(oldDeviceId).toUpperCase() === String(device.device_id).toUpperCase()) {
                    opt.selected = true;
                    oldDeviceApplied = true;
                }
                deviceSelect.appendChild(opt);
            });

            if (devices.length === 1 && String(deviceSelect.value || '') === '') {
                deviceSelect.value = String(devices[0].device_id || '');
            }
        }

        const selectUser = (item) => {
            userHidden.value = String(item.value || '');
            userInput.value = String(item.label || '');
            closePicker(userList);
            rebuildDeviceOptions();
        };

        userInput.addEventListener('focus', () => {
            renderPickerResults(userList, hostUserItems.slice(0, 20), selectUser);
        });

        userInput.addEventListener('input', () => {
            userHidden.value = '';
            const query = String(userInput.value || '').trim().toLowerCase();
            const filtered = query === ''
                ? hostUserItems.slice(0, 20)
                : hostUserItems.filter((item) => item.label.toLowerCase().includes(query)).slice(0, 20);

            renderPickerResults(userList, filtered, selectUser);
        });

        const selectGame = (item) => {
            gameHidden.value = String(item.value || '').toUpperCase();
            gameInput.value = String(item.label || '');
            closePicker(gameList);
        };

        gameInput.addEventListener('focus', () => {
            renderPickerResults(gameList, gameSeedItems.slice(0, 20), selectGame);
        });

        gameInput.addEventListener('input', () => {
            gameHidden.value = '';
            const queryRaw = String(gameInput.value || '').trim();
            const query = queryRaw.toLowerCase();

            if (gameSearchTimer) {
                clearTimeout(gameSearchTimer);
            }

            if (queryRaw.length === 0) {
                renderPickerResults(gameList, gameSeedItems.slice(0, 20), selectGame);
                return;
            }

            if (queryRaw.length < 2) {
                const filteredSeed = gameSeedItems
                    .filter((item) => item.label.toLowerCase().includes(query))
                    .slice(0, 30);
                renderPickerResults(gameList, filteredSeed, selectGame);
                return;
            }

            gameSearchTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`${gameSearchUrl}?q=${encodeURIComponent(queryRaw)}`, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        cache: 'no-store',
                    });

                    if (!response.ok) {
                        return;
                    }

                    const payload = await response.json();
                    const items = Array.isArray(payload?.items)
                        ? payload.items.map((item) => {
                            const gameId = String(item?.game_id || '').toUpperCase();
                            const gameName = String(item?.name || '').trim();

                            return {
                                value: gameId,
                                label: `${gameName} (${gameId})`,
                            };
                        }).filter((item) => item.value !== '' && item.label.trim() !== '')
                        : [];

                    renderPickerResults(gameList, items, selectGame);
                } catch (error) {
                }
            }, 220);
        });

        if (oldUserId !== '') {
            const selected = hostUserItems.find((item) => item.value === oldUserId);
            if (selected) {
                userHidden.value = selected.value;
                userInput.value = selected.label;
            }
        }

        if (oldGameId) {
            const normalized = String(oldGameId).toUpperCase();
            const seedMatch = gameSeedItems.find((item) => item.value === normalized);
            gameHidden.value = normalized;
            gameInput.value = seedMatch ? seedMatch.label : normalized;
        }

        rebuildDeviceOptions();

        document.addEventListener('click', (event) => {
            if (!userList.contains(event.target) && event.target !== userInput) {
                closePicker(userList);
            }
            if (!gameList.contains(event.target) && event.target !== gameInput) {
                closePicker(gameList);
            }
        });

        // Permite submit mesmo quando operador digita direto sem clicar no item da lista.
        formEl.addEventListener('submit', (event) => {
            const typedUser = String(userInput.value || '').trim().toLowerCase();
            const typedGame = String(gameInput.value || '').trim();

            if (String(userHidden.value || '') === '' && typedUser !== '') {
                const matchedUser = hostUserItems.find((item) => item.label.toLowerCase() === typedUser)
                    || hostUserItems.find((item) => item.label.toLowerCase().includes(typedUser))
                    || null;
                if (matchedUser) {
                    userHidden.value = String(matchedUser.value || '');
                    userInput.value = String(matchedUser.label || userInput.value);
                    rebuildDeviceOptions();
                }
            }

            if (String(gameHidden.value || '') === '' && typedGame !== '') {
                const normalizedTypedGame = typedGame.toUpperCase();
                if (/^[A-F0-9]{16}$/.test(normalizedTypedGame)) {
                    gameHidden.value = normalizedTypedGame;
                } else {
                    const matchedSeed = gameSeedItems.find((item) => item.label.toLowerCase() === typedGame.toLowerCase())
                        || gameSeedItems.find((item) => item.label.toLowerCase().includes(typedGame.toLowerCase()))
                        || null;
                    if (matchedSeed) {
                        gameHidden.value = String(matchedSeed.value || '').toUpperCase();
                        gameInput.value = String(matchedSeed.label || gameInput.value);
                    }
                }
            }

            let valid = true;
            if (String(userHidden.value || '') === '') {
                userInput.setCustomValidity('Selecione um usuário da lista.');
                userInput.reportValidity();
                valid = false;
            } else {
                userInput.setCustomValidity('');
            }

            if (String(gameHidden.value || '') === '') {
                gameInput.setCustomValidity('Selecione um jogo da lista ou informe um Title ID válido.');
                gameInput.reportValidity();
                valid = false;
            } else {
                gameInput.setCustomValidity('');
            }

            if (!valid) {
                event.preventDefault();
            }
        });
    })();
</script>
@endpush
