@php
    $emptyMessage = $emptyMessage ?? 'Nenhuma tradução encontrada para os filtros aplicados.';
    $modalPrefix = $modalPrefix ?? 'translations';
    $canManageTranslations = $canManageTranslations ?? false;
@endphp

<div class="row g-3" id="translationsGrid">
    @forelse($gameGroups as $group)
        @php
            $titleId = $group['titleId'];
            $imageEndpoint = nps_resolve_game_assets(
                titleId: (string) $titleId,
                console: 'Switch'
            )['image'];
            $recent = $group['translations']->sortByDesc('created_at')->first();
            $buildCount = $group['translations']->flatMap->builds->pluck('build_id')->filter()->unique()->count();
            $gameLabel = \App\Models\Game::resolveTitleByTitleId($titleId, $group['label'] ?? $titleId);
            $dubbingCount = $group['translations']->where('has_dubbing', true)->count();
        @endphp

        <div class="col-12">
            <div class="card shadow-sm translation-group-card">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex gap-3 align-items-start">
                        <div class="translation-group-cover d-none d-md-block">
                            <img src="{{ $imageEndpoint }}" alt="{{ $gameLabel }}" loading="lazy"
                                 onerror="this.onerror=null;this.src='{{ asset('assets/nogameimage.jpg') }}';">
                        </div>

                        <div class="translation-group-summary flex-grow-1 min-w-0">
                            <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                                <div class="min-w-0">
                                    <div class="text-uppercase small fw-bold text-muted mb-1">
                                        {{ $titleId !== 'unknown' ? $titleId : 'TitleID indefinido' }}
                                    </div>
                                    <h3 class="h5 fw-bold mb-1 text-truncate">{{ $gameLabel }}</h3>
                                    <div class="text-muted small">
                                        Atualizado {{ $recent ? $recent->created_at->diffForHumans() : 'sem dados' }}
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 justify-content-end">
                                    <span class="badge bg-dark text-white">{{ $group['translations']->count() }} pacote(s)</span>
                                    <span class="badge bg-info text-dark">{{ $buildCount }} BID(s)</span>
                                    @if($dubbingCount > 0)
                                        <span class="badge bg-warning text-dark">{{ $dubbingCount }} com dublagem</span>
                                    @endif
                                </div>
                            </div>

                            <div class="chip-row mt-3">
                                <span class="chip"><i class="bi bi-search"></i> Buscar por jogo ou TitleID</span>
                                <span class="chip"><i class="bi bi-box-seam"></i> {{ $group['translations']->count() }} zip(s)</span>
                                <span class="chip"><i class="bi bi-cpu"></i> {{ $buildCount }} BID(s) cadastrados</span>
                            </div>
                        </div>
                    </div>

                    <div class="list-group list-group-flush mt-3">
                        @foreach($group['translations'] as $translation)
                            @php
                                $buildNames = $translation->builds->pluck('build_label')->filter()->implode(', ');
                                $buildIds = $translation->builds->pluck('build_id')->filter()->take(3)->implode(', ');
                            @endphp
                            <div class="list-group-item px-0 translation-item bg-transparent">
                                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                                            <h4 class="h6 fw-bold mb-0 text-truncate">{{ $translation->title }}</h4>
                                            <span class="badge {{ $translation->visibility === 'public' ? 'bg-success' : 'bg-secondary' }} text-white text-uppercase">
                                                {{ $translation->visibility }}
                                            </span>
                                            @if($translation->has_dubbing)
                                                <span class="badge bg-warning text-dark">Dublagem</span>
                                            @endif
                                        </div>
                                        <div class="text-muted small">
                                            {{ $translation->description ?: 'Sem descrição cadastrada.' }}
                                        </div>
                                        <div class="meta-row mt-2 text-muted small">
                                            <span><i class="bi bi-box-seam me-1"></i>{{ $translation->archive_name }}</span>
                                            <span><i class="bi bi-collection me-1"></i>{{ $translation->builds->count() }} BID(s)</span>
                                            <span><i class="bi bi-hdd me-1"></i>{{ number_format(((int) $translation->archive_size) / 1024 / 1024, 2, ',', '.') }} MB</span>
                                            <span><i class="bi bi-clock me-1"></i>{{ $translation->updated_at->diffForHumans() }}</span>
                                        </div>
                                        <div class="meta-row mt-2">
                                            @if($buildNames !== '')
                                                <span class="text-muted small">{{ $buildNames }}</span>
                                            @endif
                                            @if($buildIds !== '')
                                                <span class="text-muted small">BIDs: {{ $buildIds }}</span>
                                            @else
                                                <span class="text-muted small">Compatibilidade baseada em TitleID.</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 align-items-start justify-content-lg-end">
                                        @if($canManageTranslations && $translation->visibility === 'private')
                                            <form action="{{ route('translations.publish', $translation) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Publicar esta tradução agora?');">
                                                    <i class="bi bi-globe2 me-1"></i> Publicar
                                                </button>
                                            </form>
                                        @endif
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#{{ $modalPrefix }}-modal-translation-{{ $translation->id }}">
                                            <i class="bi bi-eye me-1"></i> Ver e editar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($canManageTranslations && $titleId !== 'unknown')
                        <div class="d-flex justify-content-end mt-3">
                            <form action="{{ route('translations.destroy-by-titleid', ['titleid' => $titleId]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir todas as traduções deste TitleID? Esta ação remove os arquivos e não pode ser desfeita.');">
                                    <i class="bi bi-trash3 me-1"></i> Excluir todas deste TitleID
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @foreach($group['translations'] as $translation)
            @php
                $meta = is_array($translation->metadata ?? null) ? $translation->metadata : [];
                $existingBuildIds = $translation->builds->pluck('build_id')->filter()->implode("\n");
                $existingBuildLabel = (string) ($translation->builds->pluck('build_label')->filter()->first() ?? '');
                $existingCompatNotes = (string) ($translation->builds->pluck('compatibility_notes')->filter()->first() ?? '');
            @endphp
            <div class="modal fade translation-detail-modal" id="{{ $modalPrefix }}-modal-translation-{{ $translation->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header">
                                <div class="min-w-0">
                                    <div class="chip-row mb-2">
                                        <span class="chip">{{ $translation->titleid }}</span>
                                        <span class="chip">{{ $translation->visibility }}</span>
                                        <span class="chip">{{ $translation->builds->count() }} BID(s)</span>
                                        @if($translation->has_dubbing)
                                        <span class="chip">Dublagem</span>
                                    @endif
                                </div>
                                <h3 class="modal-title h5 fw-bold mb-1 text-truncate">{{ $translation->title }}</h3>
                                <div class="text-muted small">
                                    {{ $translation->description ?: 'Sem descrição cadastrada.' }}
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>

                        <div class="modal-body p-3 p-lg-4">
                            <div class="row g-3">
                                <div class="col-lg-4">
                                    <div class="detail-panel p-3 p-lg-4 h-100">
                                        <h6 class="fw-bold">Resumo do pacote</h6>
                                        <div class="fact-list">
                                            <div class="fact-item">
                                                <span class="label">TitleID</span>
                                                <span class="value">{{ $translation->titleid }}</span>
                                            </div>
                                            <div class="fact-item">
                                                <span class="label">Arquivo</span>
                                                <span class="value">{{ $translation->archive_name }}</span>
                                            </div>
                                            <div class="fact-item">
                                                <span class="label">Tamanho</span>
                                                <span class="value">{{ number_format(((int) $translation->archive_size) / 1024 / 1024, 2, ',', '.') }} MB</span>
                                            </div>
                                            <div class="fact-item">
                                                <span class="label">Criado</span>
                                                <span class="value">{{ $translation->created_at->format('d/m/Y H:i') }}</span>
                                            </div>
                                            <div class="fact-item">
                                                <span class="label">Atualizado</span>
                                                <span class="value">{{ $translation->updated_at->format('d/m/Y H:i') }}</span>
                                            </div>
                                            <div class="fact-item">
                                                <span class="label">SHA256</span>
                                                <span class="value">{{ $translation->archive_sha256 ?: 'Nao calculado' }}</span>
                                            </div>
                                        </div>

                                        <div class="details-box mt-3">
                                            <details>
                                                <summary>Arquivos detectados</summary>
                                                @if(!empty($meta['roots']) || !empty($meta['sample_files']))
                                                    <div class="file-list">
                                                        @if(!empty($meta['roots']))
                                                            <div>
                                                                <div class="small text-muted mb-1">Raizes</div>
                                                                <div class="d-flex flex-wrap gap-2">
                                                                    @foreach($meta['roots'] as $root)
                                                                        <span class="badge text-bg-light border">{{ $root }}</span>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                        @if(!empty($meta['sample_files']))
                                                            <div>
                                                                <div class="small text-muted mb-1">Amostras</div>
                                                                @foreach($meta['sample_files'] as $file)
                                                                    <code>{{ $file }}</code>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                @else
                                                    <p class="detail-copy mb-0 mt-2">Nenhum arquivo de amostra foi registrado para este pacote.</p>
                                                @endif
                                            </details>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-8">
                                    <div class="edit-panel p-3 p-lg-4">
                                        <h6 class="fw-bold">{{ $canManageTranslations ? 'Editar tradução' : 'Compatibilidade cadastrada' }}</h6>

                                        @if($canManageTranslations)
                                            <form action="{{ route('translations.update', $translation) }}" method="POST" class="row g-3">
                                                @csrf
                                                @method('PATCH')

                                                <div class="col-md-8">
                                                    <label class="form-label">Título</label>
                                                    <input type="text" name="title" class="form-control" maxlength="120" value="{{ old('title', $translation->title) }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label">Visibilidade</label>
                                                    <select name="visibility" class="form-select">
                                                        <option value="public" @selected(old('visibility', $translation->visibility) === 'public')>Público</option>
                                                        <option value="private" @selected(old('visibility', $translation->visibility) === 'private')>Privado</option>
                                                    </select>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">TitleID</label>
                                                    <input type="text" class="form-control" value="{{ $translation->titleid }}" disabled>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label d-block">Variante</label>
                                                    <div class="form-check form-switch mt-2">
                                                        <input type="checkbox" class="form-check-input" id="{{ $modalPrefix }}-dub-{{ $translation->id }}" name="has_dubbing" value="1" @checked(old('has_dubbing', $translation->has_dubbing))>
                                                        <label class="form-check-label" for="{{ $modalPrefix }}-dub-{{ $translation->id }}">Inclui dublagem</label>
                                                    </div>
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label">Descrição</label>
                                                    <textarea name="description" rows="3" class="form-control" maxlength="2000">{{ old('description', $translation->description) }}</textarea>
                                                </div>

                                                <div class="col-md-6">
                                                    <label class="form-label">Build label</label>
                                                    <input type="text" name="build_label" class="form-control" maxlength="120" value="{{ old('build_label', $existingBuildLabel) }}" placeholder="Ex: v1.2.0">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Notas de compatibilidade</label>
                                                    <input type="text" name="compat_notes" class="form-control" maxlength="800" value="{{ old('compat_notes', $existingCompatNotes) }}">
                                                </div>

                                                <div class="col-12">
                                                    <label class="form-label">BIDs compatíveis</label>
                                                    <textarea name="compatible_build_ids" rows="4" class="form-control" placeholder="Um BID por linha">{{ old('compatible_build_ids', $existingBuildIds) }}</textarea>
                                                    <div class="form-text">Use um BID por linha. O label e as notas acima serão aplicados aos BIDs listados.</div>
                                                </div>

                                                <div class="col-12 d-flex flex-wrap justify-content-between gap-2 pt-2">
                                                    <button type="submit" form="translation-delete-{{ $translation->id }}" class="btn btn-outline-danger" onclick="return confirm('Excluir esta tradução e remover o ZIP salvo?');">
                                                        <i class="bi bi-trash me-1"></i> Excluir
                                                    </button>
                                                    <div class="d-flex gap-2">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="bi bi-save me-1"></i> Salvar
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>

                                            <form id="translation-delete-{{ $translation->id }}" action="{{ route('translations.destroy', $translation) }}" method="POST" class="d-none">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        @else
                                            @if($translation->builds->isNotEmpty())
                                                <div class="chip-row mb-3">
                                                    @foreach($translation->builds as $build)
                                                        <span class="chip">{{ $build->build_id }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            <p class="detail-copy mb-0">
                                                Esta tradução {{ $translation->builds->isNotEmpty() ? 'também' : 'somente' }} pode ser localizada pelo homebrew usando TitleID{{ $translation->builds->isNotEmpty() ? ' e pelos BIDs cadastrados.' : '.' }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @empty
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-translate display-1 opacity-25"></i>
            <p class="mt-3">{{ $emptyMessage }}</p>
        </div>
    @endforelse
</div>
