@extends('layouts.admin')

@section('title', 'Realtime Operations')
@section('breadcrumb', 'Realtime Dashboard')

@section('content')
    <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-lg-4">
        @foreach([
            ['label' => 'Users Online', 'icon' => 'fas fa-user-friends', 'id' => 'metric-users', 'note' => 'unique device/device heartbeats (last 2m)'],
            ['label' => 'Active Streams', 'icon' => 'fas fa-play', 'id' => 'metric-streams', 'note' => 'concurrent stream sessions being served'],
            ['label' => 'API RPS', 'icon' => 'fas fa-sync-alt', 'id' => 'metric-api', 'note' => 'requests per second (hb/api route)'],
            ['label' => 'Downloads / Min', 'icon' => 'fas fa-arrow-down', 'id' => 'metric-downloads', 'note' => 'rate:downloads:minute counter'],
            ['label' => 'Conversões R$ 49,90 / ano', 'icon' => 'fas fa-coins', 'id' => 'metric-plan-annual', 'note' => 'pagamentos aprovados (última hora)'],
        ] as $metric)
            <div class="col">
                <div class="card shadow-sm border rounded-4 h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <h5 class="mb-0">{{ $metric['label'] }}</h5>
                            <i class="{{ $metric['icon'] }} text-muted ms-auto fs-5"></i>
                        </div>
                        <h1 class="display-5 fw-bold mb-2" id="{{ $metric['id'] }}">0</h1>
                        <p class="text-muted small mb-0">{{ $metric['note'] }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row mt-3 g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm border rounded-4">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0">Top Games</h5>
                        <small class="text-muted ms-auto">live leaderboard</small>
                    </div>
                    <div id="list-top_games" class="list-group list-group-flush">
                        <p class="text-muted">Awaiting data…</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0">Provider Usage</h5>
                        <small class="text-muted ms-auto">gdrive / onedrive</small>
                    </div>
                    <div id="panel-provider_usage" class="d-flex flex-column gap-2">
                        <p class="text-muted mb-0">Waiting for metrics</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <h5 class="mb-0">Top Endpoints</h5>
                        <small class="text-muted ms-auto">per second</small>
                    </div>
                    <div id="list-top_endpoints" class="list-group list-group-flush">
                        <p class="text-muted">Awaiting data…</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3">Errors & Jobs</h5>
                    <div class="row text-center">
                        <div class="col-4">
                            <p class="text-muted mb-1">All</p>
                            <strong id="metric-error-all">0</strong>
                        </div>
                        <div class="col-4">
                            <p class="text-muted mb-1">4xx</p>
                            <strong id="metric-error-4xx">0</strong>
                        </div>
                        <div class="col-4">
                            <p class="text-muted mb-1">5xx</p>
                            <strong id="metric-error-5xx">0</strong>
                        </div>
                    </div>
                    <div class="row text-center mt-2">
                        <div class="col-4">
                            <p class="text-muted mb-1">Provider</p>
                            <strong id="metric-error-provider">0</strong>
                        </div>
                        <div class="col-4">
                            <p class="text-muted mb-1">Timeout</p>
                            <strong id="metric-error-timeout">0</strong>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-4">
                            <p class="text-muted mb-1">Jobs Proc.</p>
                            <strong id="metric-jobs-processing">0</strong>
                        </div>
                        <div class="col-4">
                            <p class="text-muted mb-1">Completed</p>
                            <strong id="metric-jobs-completed">0</strong>
                        </div>
                        <div class="col-4">
                            <p class="text-muted mb-1">Failed</p>
                            <strong id="metric-jobs-failed">0</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3">Bandwidth</h5>
                    <p class="display-6 fw-bold" id="metric-bandwidth">0 B</p>
                    <small class="text-muted">estimated bytes tracked (recent window)</small>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="mb-3">System Health</h5>
                    <p class="mb-1"><strong>Redis:</strong> <span id="system-redis">checking</span></p>
                    <p class="mb-0"><strong>Last Pulse:</strong> <span id="system-pulse">-</span></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card shadow-sm border rounded-4 border-secondary border-opacity-25">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h6 class="mb-1">Data Source</h6>
                            <p class="text-muted mb-0">TelemetryService → Redis live counters</p>
                        </div>
                        <small class="text-muted" id="metric-last-update">Última atualização: —</small>
                    </div>
                    <p class="text-break text-muted" id="metric-source">Dado do snapshot em <code>/app/Services/TelemetryService.php</code> (chaves `live:*`, `rate:*`, `top:*`).</p>
                    <div class="d-flex flex-wrap gap-2" id="metric-key-hint">
                        <span class="badge bg-light text-dark border">live:users</span>
                        <span class="badge bg-light text-dark border">live:downloads</span>
                        <span class="badge bg-light text-dark border">rate:api:sec</span>
                        <span class="badge bg-light text-dark border">top:games</span>
                        <span class="badge bg-light text-dark border">errors:5xx</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        (function () {
            const endpoint = '{{ route('admin.realtime.metrics') }}';
            const elements = {
                users: document.getElementById('metric-users'),
                downloads: document.getElementById('metric-downloads'),
                api: document.getElementById('metric-api'),
                streams: document.getElementById('metric-streams'),
                planAnnual: document.getElementById('metric-plan-annual'),
                bandwidth: document.getElementById('metric-bandwidth'),
                errors5xx: document.getElementById('metric-error-5xx'),
                errors4xx: document.getElementById('metric-error-4xx'),
                errorsAll: document.getElementById('metric-error-all'),
                errorsProvider: document.getElementById('metric-error-provider'),
                errorsTimeout: document.getElementById('metric-error-timeout'),
                jobsProcessing: document.getElementById('metric-jobs-processing'),
                jobsCompleted: document.getElementById('metric-jobs-completed'),
                jobsFailed: document.getElementById('metric-jobs-failed'),
                redis: document.getElementById('system-redis'),
                pulse: document.getElementById('system-pulse'),
                topGames: document.getElementById('list-top_games'),
                topEndpoints: document.getElementById('list-top_endpoints'),
                provider: document.getElementById('panel-provider_usage'),
                lastUpdate: document.getElementById('metric-last-update'),
                source: document.getElementById('metric-source'),
                keyHint: document.getElementById('metric-key-hint'),
            };

            const redisKeyList = [
                'live:users',
                'live:downloads',
                'rate:api:sec',
                'rate:downloads:minute',
                'top:games',
                'top:endpoints',
                'errors:all',
                'errors:4xx',
                'errors:5xx',
                'errors:provider',
                'jobs:processing',
                'provider:gdrive',
                'provider:onedrive',
                'plan:conversion:annual_49_90',
            ];

            function safeNumber(value) {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? parsed : 0;
            }

            function formatBytes(bytes) {
                if (bytes < 1024) return `${bytes} B`;
                const units = ['B', 'KB', 'MB', 'GB', 'TB'];
                let idx = 0;
                let value = bytes;
                while (value >= 1024 && idx < units.length - 1) {
                    value /= 1024;
                    idx++;
                }
                return `${value.toFixed(1)} ${units[idx]}`;
            }

            function renderList(target, items) {
                if (!Array.isArray(items) || items.length === 0) {
                    target.innerHTML = '<p class="text-muted">No activity</p>';
                    return;
                }
                const frag = document.createDocumentFragment();
                items.forEach(item => {
                    if (!item) return;
                    const div = document.createElement('div');
                    div.className = 'd-flex justify-content-between mb-2 border-bottom pb-2';
                    div.innerHTML = `<span class="text-truncate me-3">${item.label || '—'}</span><strong>${item.score ?? 0}</strong>`;
                    frag.appendChild(div);
                });
                target.innerHTML = '';
                target.appendChild(frag);
            }

            function renderProviders(data) {
                const order = ['gdrive', 'onedrive'];
                const frag = document.createDocumentFragment();
                order.forEach(provider => {
                    const div = document.createElement('div');
                    div.className = 'd-flex justify-content-between';
                    div.innerHTML = `<span class="text-uppercase text-muted">${provider}</span><strong>${safeNumber(data?.[provider])}</strong>`;
                    frag.appendChild(div);
                });
                elements.provider.innerHTML = '';
                elements.provider.appendChild(frag);
            }

            function renderKeyHint(keys) {
                if (!elements.keyHint) return;
                const frag = document.createDocumentFragment();
                keys.forEach(key => {
                    const badge = document.createElement('span');
                    badge.className = 'badge bg-light text-dark border';
                    badge.textContent = key;
                    frag.appendChild(badge);
                });
                elements.keyHint.innerHTML = '';
                elements.keyHint.appendChild(frag);
            }

            function refresh() {
                fetch(endpoint, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(resp => {
                        if (!resp.ok) throw new Error('metrics error');
                        return resp.json();
                    })
                    .then(data => {
                        elements.users.textContent = safeNumber(data.users_online);
                        elements.downloads.textContent = safeNumber(data.downloads_per_min ?? data.downloads_active);
                        elements.api.textContent = safeNumber(data.api_rps);
                        elements.streams.textContent = safeNumber(data.streams_active);
                        elements.planAnnual.textContent = safeNumber(data.plan_conversions?.annual_49_90);
                        elements.bandwidth.textContent = formatBytes(safeNumber(data.bandwidth_estimated));
                        elements.errorsAll.textContent = safeNumber(data.errors?.all);
                        elements.errors4xx.textContent = safeNumber(data.errors?.['4xx']);
                        elements.errors5xx.textContent = safeNumber(data.errors?.['5xx']);
                        elements.errorsProvider.textContent = safeNumber(data.errors?.provider);
                        elements.errorsTimeout.textContent = safeNumber(data.errors?.timeout);
                        elements.jobsProcessing.textContent = safeNumber(data.jobs?.processing);
                        elements.jobsCompleted.textContent = safeNumber(data.jobs?.completed);
                        elements.jobsFailed.textContent = safeNumber(data.jobs?.failed);
                        elements.redis.textContent = data.system_health?.redis_ping ?? 'unknown';
                        elements.pulse.textContent = data.system_health?.last_pulse ?? '-';
                        renderList(elements.topGames, data.top_games);
                        renderList(elements.topEndpoints, data.top_endpoints);
                        renderProviders(data.provider_usage ?? {});
                        renderKeyHint(redisKeyList);
                        elements.lastUpdate.textContent = `Última atualização: ${new Date().toLocaleTimeString()}`;
                        elements.source.textContent = 'Snapshot: TelemetryService → Redis keys (live:*, rate:*, top:*, errors:*, jobs:*, provider:*)';
                    })
                    .catch(() => {
                        elements.redis.textContent = 'offline';
                        elements.topGames.innerHTML = '<p class="text-muted">Unable to poll metrics</p>';
                    });
            }

            refresh();
            setInterval(refresh, 2000);
        })();
    </script>
@endsection
