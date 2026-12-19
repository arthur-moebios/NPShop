@php
    $showValidationForm = (bool)($showValidationForm ?? false);
    $emptyMessage = $emptyMessage ?? 'Nenhum cheat encontrado para os filtros aplicados.';
    $modalPrefix = $modalPrefix ?? 'cheats';
    $renderHeavyModal = (int) ($gameGroups->count() ?? 0) <= 2;
@endphp

<div class="row g-3" id="cheatsGrid">
    @forelse($gameGroups as $group)
        @php
            $groupWorks = $group['cheats']->sum(fn($cheat) => $cheat->validations->where('result', 'works')->count());
            $groupFails = $group['cheats']->sum(fn($cheat) => $cheat->validations->where('result', 'fails')->count());
            $sampleCheat = $group['cheats']->first();
            $consoleName = trim($sampleCheat->metadata['game_platform'] ?? '') ?: 'Switch';
            $titleId = $group['titleId'];
            $imageEndpoint = nps_resolve_game_assets(
                titleId: (string)$titleId,
                console: $consoleName
            )['image'];
            $recent = $group['cheats']->sortByDesc('created_at')->first();
            $gameLabel = \App\Models\Game::resolveTitleByTitleId(
                $titleId,
                $sampleCheat->metadata['game_title'] ?? $group['label'] ?? $titleId
            );
            $buildCoverage = $group['cheats']->flatMap(fn($cheat) => $cheat->builds->pluck('build_label'))
                ->filter()
                ->unique()
                ->values();
            $bidCoverage = $group['cheats']->pluck('pid')
                ->filter()
                ->unique()
                ->values();
            $sortedCheats = $group['cheats']->sortByDesc(function ($cheat) {
                $works = $cheat->validations->where('result', 'works')->count();
                $fails = $cheat->validations->where('result', 'fails')->count();
                $score = ($works * 10) - ($fails * 4);
                $freshness = optional($cheat->created_at)->timestamp ?? 0;

                return ($score * 1000000000) + $freshness;
            })->values();
            $featuredCheatId = optional($sortedCheats->first())->id;
            $gameModalId = $modalPrefix . '-modal-game-' . md5((string) $titleId);
        @endphp
        <div class="col-sm-6 col-lg-4 col-xl-3 game-card-wrapper">
            <div class="card h-100 shadow-sm border">
                <div class="position-relative">
                    <div class="ratio ratio-1x1">
                        <img src="{{ $imageEndpoint }}" class="card-img-top object-fit-cover" alt="{{ $gameLabel }}" loading="lazy"
                             onerror="this.onerror=null;this.src='{{ asset('assets/nogameimage.jpg') }}';">
                    </div>
                    <div class="position-absolute top-0 start-0 m-2 d-flex gap-2 flex-wrap">
                        <span class="badge bg-dark bg-opacity-75 text-white small">{{ $consoleName }}</span>
                        <span class="badge bg-info text-dark small">{{ $group['cheats']->count() }} cheats</span>
                    </div>
                </div>
                <div class="card-body d-flex flex-column gap-2 p-3">
                    <div>
                        <h6 class="card-title fw-bold mb-1 text-truncate">{{ $gameLabel }}</h6>
                        <div class="small text-muted mb-2">
                            <div>Atualizado {{ $recent ? $recent->created_at->diffForHumans() : '—' }}</div>
                            <div><code>{{ $titleId !== 'unknown' ? $titleId : 'sem titleid' }}</code></div>
                        </div>
                    </div>
                    <div class="game-card-kicker">
                        <span class="chip"><i class="bi bi-check2-circle text-success"></i> {{ $groupWorks }} OK</span>
                        <span class="chip"><i class="bi bi-x-circle text-danger"></i> {{ $groupFails }} falhas</span>
                        <span class="chip"><i class="bi bi-cpu"></i> {{ max(1, $buildCoverage->count()) }} builds</span>
                    </div>
                    @if($sortedCheats->isNotEmpty())
                        <div class="small text-muted mb-2">
                            <strong class="text-dark">Melhor ponto de partida:</strong> {{ $sortedCheats->first()->title }}
                        </div>
                    @endif
                    <div class="mt-2">
                        <div class="small text-muted mb-1">BIDs disponíveis</div>
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($bidCoverage->take(6) as $bid)
                                <span class="badge bg-light text-dark border" title="{{ $bid }}">
                                    <code>{{ \Illuminate\Support\Str::limit((string) $bid, 18, '...') }}</code>
                                </span>
                            @empty
                                <span class="text-muted small">Sem BID informado</span>
                            @endforelse
                            @if($bidCoverage->count() > 6)
                                <span class="badge bg-secondary">+{{ $bidCoverage->count() - 6 }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3">
                        @if($renderHeavyModal)
                            <button class="btn btn-sm btn-outline-primary w-100" type="button" data-bs-toggle="modal" data-bs-target="#{{ $gameModalId }}">
                                <i class="bi bi-info-circle me-1"></i> Ver cheats
                            </button>
                        @else
                            <a class="btn btn-sm btn-outline-primary w-100"
                               href="{{ route('cheats.manage', array_merge(request()->query(), ['titleid' => $titleId, 'page' => 1])) }}">
                                <i class="bi bi-filter-circle me-1"></i> Abrir jogo
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @if($renderHeavyModal)
        @php
            $modalImage = nps_resolve_game_assets(
                titleId: (string)($titleId ?? ''),
                console: (string)($sampleCheat->metadata['game_platform'] ?? 'Switch')
            )['image'];
        @endphp
        <div class="modal fade nps-detail-modal" id="{{ $gameModalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-fullscreen modal-dialog-scrollable m-0">
                <div class="modal-content border-0 overflow-hidden detail-modal-shell">
                    <div class="position-relative bg-dark ratio ratio-16x9">
                        <img src="{{ $modalImage }}" class="w-100 h-100 object-fit-contain opacity-80" onerror="this.style.display='none'" alt="{{ $gameLabel }}">
                        <div class="position-absolute top-0 start-0 m-3 d-flex flex-column gap-2">
                            <span class="badge bg-light text-dark">{{ $sampleCheat->metadata['game_platform'] ?? 'Switch' }}</span>
                            <span class="badge bg-info text-dark">{{ $sortedCheats->count() }} cheats</span>
                        </div>
                        <button type="button" class="detail-modal-close" data-bs-dismiss="modal" aria-label="Fechar">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div>
                                <h5 class="fw-bold mb-1">{{ $gameLabel }}</h5>
                                <div class="small text-muted">TitleID {{ $titleId !== 'unknown' ? $titleId : '—' }}</div>
                            </div>
                        </div>
                        <div class="d-flex flex-column gap-3">
                            @foreach($sortedCheats as $cheat)
                                @php
                                    $modalMeta = is_array($cheat->metadata ?? null) ? $cheat->metadata : [];
                                    $modalDescription = trim((string)($cheat->description ?? ''));
                                    $descriptionLooksLikeLabel = $modalDescription !== '' && (
                                        $modalDescription === $cheat->title
                                        || $modalDescription === '[' . $cheat->title . ']'
                                    );
                                    $works = $cheat->validations->where('result', 'works')->count();
                                    $fails = $cheat->validations->where('result', 'fails')->count();
                                @endphp
                                <div class="border rounded-3 p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div>
                                            <div class="fw-semibold">{{ $cheat->title }}</div>
                                            <div class="small text-muted">BID {{ $cheat->pid ?? '—' }} · {{ $cheat->created_at->diffForHumans() }}</div>
                                        </div>
                                        <span class="badge {{ $cheat->visibility === 'public' ? 'bg-success' : 'bg-secondary' }} text-uppercase">{{ $cheat->visibility }}</span>
                                    </div>
                                    @if(!$descriptionLooksLikeLabel && $modalDescription !== '')
                                        <p class="text-muted small mt-2 mb-2">{{ $modalDescription }}</p>
                                    @endif
                                    @if($cheat->builds->isNotEmpty())
                                        <div class="small text-muted mb-2">
                                            Builds: {{ $cheat->builds->pluck('build_label')->filter()->implode(', ') ?: 'Versão genérica' }}
                                        </div>
                                    @endif
                                    <div class="d-flex gap-2 flex-wrap align-items-center mb-2">
                                        <span class="text-muted small">{{ $works }}✓ · {{ $fails }}✗</span>
                                        <span class="text-muted small">Criado por {{ $cheat->creator->name ?? '—' }}</span>
                                        @if($cheat->id === $featuredCheatId && $works > 0)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Mais confiável</span>
                                        @endif
                                    </div>
                                    @php
                                        $rawSnippet = trim((string)($cheat->code_snippet ?? ''));
                                    @endphp
                                    <div class="d-flex gap-2 flex-wrap">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-copy-snippet="{{ e($rawSnippet) }}">
                                            Copiar tudo
                                        </button>
                                    </div>
                                    <details class="mt-2">
                                        <summary class="small text-primary" style="cursor:pointer;">Mostrar código</summary>
                                        <pre class="cheat-snippet-preview bg-dark text-white rounded-3 p-3 mb-0 mt-2" style="white-space: pre-wrap;">{{ $rawSnippet !== '' ? $rawSnippet : 'Sem código disponível.' }}</pre>
                                    </details>
                                    @if($showValidationForm)
                                        <form action="{{ route('cheats.validate', $cheat) }}" method="POST" class="d-flex flex-column gap-2 mt-2">
                                            @csrf
                                            <select name="result" class="form-select form-select-sm" required>
                                                <option value="works">Funcionou</option>
                                                <option value="fails">Falhou</option>
                                            </select>
                                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Comentário (opcional)">
                                            <button class="btn btn-sm btn-primary">Validar</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @empty
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-joystick display-1 opacity-25"></i>
            <p class="mt-3">{{ $emptyMessage }}</p>
        </div>
    @endforelse
</div>
