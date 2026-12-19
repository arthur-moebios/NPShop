<div class="modal fade" id="createCheatModal" tabindex="-1" aria-labelledby="createCheatModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg h-100">
            <form action="{{ route('cheats.store') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column h-100">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold" id="createCheatModalLabel">Enviar cheat</h5>
                        <p class="text-muted small mb-0">Cadastre manualmente ou importe `.txt`/`.zip` com blocos `[Nome do Cheat]`.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body pt-3 flex-grow-1 overflow-auto" style="min-height: 0;">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Título base (opcional)</label>
                            <input type="text" name="title" class="form-control" maxlength="120" value="{{ old('title') }}">
                            <small class="text-muted">Se vazio, tentamos inferir pelo `titleid`/nome do jogo e nomes dos blocos.</small>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Visibilidade</label>
                            <select name="visibility" class="form-select">
                                <option value="public" {{ old('visibility', 'public') === 'public' ? 'selected' : '' }}>Público</option>
                                <option value="private" {{ old('visibility') === 'private' ? 'selected' : '' }}>Privado</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">TitleID</label>
                            <input type="text" name="titleid" class="form-control" maxlength="80" value="{{ old('titleid') }}" placeholder="0100XXXXXXXXXXXX" data-cheat-titleid-input>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">PID / BuildID (opcional)</label>
                            <input type="text" name="pid" class="form-control" maxlength="80" value="{{ old('pid') }}" data-cheat-pid-input>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Categoria</label>
                            <input type="text" name="category" class="form-control" maxlength="80" value="{{ old('category') }}" placeholder="Ex: HP infinito">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jogo (busca por nome)</label>
                            <input type="text" class="form-control" maxlength="120" value="{{ old('game_title') }}" placeholder="Ex: Zelda Tears of the Kingdom" data-cheat-game-lookup list="cheat-game-lookup-list">
                            <datalist id="cheat-game-lookup-list"></datalist>
                            <input type="hidden" name="game_title" value="{{ old('game_title') }}" data-cheat-game-title-hidden>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">BID (build label)</label>
                            <input type="text" name="build_label" class="form-control" maxlength="120" value="{{ old('build_label') }}" placeholder="Ex: 3CA12DFAAF9C82DA" data-cheat-build-input>
                            <div class="small text-muted mt-1" data-cheat-build-hint>Se vazio, tentamos inferir de `@build`, `@pid` ou nome do `.txt`.</div>
                            <div class="mt-2 d-flex flex-wrap gap-2" data-cheat-build-suggestions></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Plataforma</label>
                            <input type="text" name="game_platform" class="form-control" maxlength="60" value="{{ old('game_platform', 'Switch') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notas de compatibilidade</label>
                            <input type="text" name="compat_notes" class="form-control" maxlength="800" value="{{ old('compat_notes') }}" placeholder="Firmware, versão, observações">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descrição</label>
                            <textarea name="description" rows="3" class="form-control" maxlength="2000">{{ old('description') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Código / cheat manual</label>
                            <textarea name="code_snippet" rows="7" class="form-control" placeholder="[Infinite HP]&#10;04000000 12345678 00000063">{{ old('code_snippet') }}</textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Importar arquivo</label>
                            <input type="file" name="cheats_file" class="form-control" accept=".txt,.zip,text/plain,application/zip,application/x-zip-compressed" data-cheat-file-input>
                            <small class="text-muted">Aceita `.txt` único ou `.zip` com vários `.txt`, no mesmo padrão do backfill.</small>
                        </div>
                        <div class="col-12">
                            <div class="alert alert-light border rounded-4 small mb-0" data-cheat-preview-box>
                                <div class="fw-semibold mb-1">Prévia da importação</div>
                                <div class="text-muted" data-cheat-preview-text>Nenhum arquivo analisado ainda.</div>
                                <div class="text-muted mt-1">Metadados suportados por bloco: <code>@build:</code>, <code>@pid:</code>, <code>@titleid:</code>, <code>@category:</code>, <code>@description:</code>.</div>
                                <div class="mt-2 d-flex flex-wrap gap-2" data-cheat-preview-list></div>
                                <div class="mt-2 d-grid gap-1" data-cheat-compat-list></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 cheat-create-modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button class="btn btn-primary">Enviar cheat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    #createCheatModal {
        z-index: 10080 !important;
    }

    @media (max-width: 767.98px) {
        #createCheatModal .modal-dialog {
            margin: .5rem;
            height: calc(100dvh - 1rem);
            max-width: calc(100vw - 1rem);
        }

        #createCheatModal .modal-content {
            height: 100%;
            max-height: 100%;
        }

        #createCheatModal .modal-body {
            padding-bottom: .75rem;
        }

        #createCheatModal .cheat-create-modal-footer {
            position: sticky;
            bottom: 0;
            z-index: 2;
            background: #fff;
            padding-bottom: calc(.75rem + env(safe-area-inset-bottom));
            box-shadow: 0 -8px 20px rgba(15, 23, 42, 0.08);
        }
    }
</style>
