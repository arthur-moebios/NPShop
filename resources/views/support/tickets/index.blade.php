@extends('layouts.admin')

@section('title', 'Meus Tickets de Suporte')
@section('page-title', 'Meus Tickets de Suporte')
@section('breadcrumb', 'Suporte / Meus Tickets')

@section('content')
    <style>
        .support-hub { display: grid; gap: 1.5rem; }
        .support-surface { border: 1px solid #d9e2ec; border-radius: 26px; background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%); box-shadow: 0 18px 42px rgba(15, 23, 42, .06); }
        .support-hero { padding: 1.6rem; background: linear-gradient(135deg, #fefefe 0%, #f4f9ff 48%, #edf6ff 100%); }
        .support-hero-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(280px, .9fr); gap: 1.2rem; align-items: stretch; }
        .support-title-kicker { font-size: .78rem; letter-spacing: .14em; text-transform: uppercase; font-weight: 800; color: #0f5ea6; margin-bottom: .7rem; }
        .support-hero-title { font-size: clamp(1.7rem, 2.3vw, 2.35rem); line-height: 1.05; font-weight: 800; color: #102a43; margin-bottom: .75rem; }
        .support-hero-copy { color: #486581; max-width: 60ch; margin-bottom: 0; }
        .support-hero-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .9rem; }
        .support-stat { border: 1px solid #d9e2ec; border-radius: 20px; padding: 1rem; background: rgba(255, 255, 255, .88); }
        .support-stat-label { font-size: .74rem; text-transform: uppercase; letter-spacing: .08em; font-weight: 800; color: #627d98; margin-bottom: .35rem; }
        .support-stat-value { font-size: 1.6rem; font-weight: 800; color: #102a43; line-height: 1; }
        .support-stat-copy { color: #627d98; font-size: .88rem; margin-top: .5rem; }
        .support-grid { display: grid; grid-template-columns: minmax(320px, .92fr) minmax(0, 1.35fr); gap: 1.25rem; }
        .support-section-head { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; margin-bottom: 1rem; }
        .support-section-title { font-size: 1rem; font-weight: 800; color: #102a43; margin: 0; }
        .support-section-copy { color: #627d98; font-size: .92rem; margin: .35rem 0 0; }
        .support-form-grid { display: grid; gap: 1rem; }
        .support-form-note { border: 1px dashed #bfd4e6; border-radius: 18px; padding: .95rem 1rem; background: #f8fbff; color: #486581; font-size: .9rem; }
        .support-quick-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-bottom: 1rem; }
        .support-quick-btn { display: inline-flex; align-items: center; gap: .55rem; border: 1px solid #bfd4e6; border-radius: 999px; padding: .7rem 1rem; background: #fff; color: #102a43; font-weight: 700; cursor: pointer; transition: border-color .16s ease, box-shadow .16s ease, transform .16s ease; }
        .support-quick-btn:hover { border-color: #0f5ea6; box-shadow: 0 10px 24px rgba(15, 94, 166, .12); transform: translateY(-1px); }
        .support-quick-btn small { display: block; color: #627d98; font-weight: 600; }
        .support-quick-btn.is-featured { border-color: #0f5ea6; background: linear-gradient(135deg, #0b5cab 0%, #0f7ae5 55%, #38a3ff 100%); color: #fff; box-shadow: 0 16px 32px rgba(15, 94, 166, .18); }
        .support-quick-btn.is-featured small { color: rgba(255, 255, 255, .84); }
        .support-quick-btn.is-featured:hover { border-color: #0f7ae5; box-shadow: 0 18px 36px rgba(15, 94, 166, .24); }
        .support-upload-note { font-size: .83rem; color: #627d98; margin-top: .4rem; }
        .support-upload-preview { margin-top: .7rem; display: none; }
        .support-upload-preview.is-visible { display: block; }
        .support-upload-card { border: 1px solid #d9e2ec; border-radius: 16px; background: #fff; padding: .85rem; }
        .support-upload-title { font-size: .73rem; letter-spacing: .08em; text-transform: uppercase; font-weight: 800; color: #627d98; margin-bottom: .25rem; }
        .support-upload-meta { color: #334e68; font-size: .88rem; font-weight: 700; word-break: break-word; margin-bottom: .65rem; }
        .support-upload-image { width: 100%; max-height: 280px; object-fit: contain; border: 1px solid #d9e2ec; border-radius: 12px; background: #f8fbff; }
        .support-upload-pdf-wrap { border: 1px solid #d9e2ec; border-radius: 12px; overflow: hidden; background: #f8fbff; }
        .support-upload-pdf { width: 100%; min-height: 300px; border: 0; display: block; background: #fff; }
        .support-ticket-list { display: grid; gap: .9rem; }
        .support-ticket-row { display: block; border: 1px solid #d9e2ec; border-radius: 20px; padding: 1rem 1.05rem; background: linear-gradient(180deg, #fff 0%, #fbfdff 100%); text-decoration: none; transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease; }
        .support-ticket-row:hover { transform: translateY(-1px); border-color: #9fbfe0; box-shadow: 0 14px 28px rgba(15, 23, 42, .07); }
        .support-ticket-top { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; }
        .support-ticket-title { font-weight: 800; color: #102a43; margin-bottom: .2rem; }
        .support-ticket-sub { color: #627d98; font-size: .88rem; }
        .support-ticket-meta { display: flex; flex-wrap: wrap; gap: .55rem; margin-top: .85rem; }
        .support-pill { display: inline-flex; align-items: center; border-radius: 999px; padding: .38rem .72rem; font-size: .76rem; font-weight: 800; letter-spacing: .02em; }
        .support-pill.is-status { background: #d9ecff; color: #0b5cab; }
        .support-pill.is-neutral { background: #edf2f7; color: #334e68; }
        .support-empty { border: 1px dashed #cbd5e1; border-radius: 20px; padding: 1.4rem; background: #fbfdff; color: #627d98; }
        .support-callout { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 1rem; align-items: center; border-radius: 24px; padding: 1.25rem 1.35rem; background: linear-gradient(135deg, #0b5cab 0%, #0f7ae5 55%, #38a3ff 100%); box-shadow: 0 22px 44px rgba(15, 94, 166, .22); color: #fff; }
        .support-callout-title { font-size: 1.02rem; font-weight: 800; color: #fff; margin: 0 0 .35rem; }
        .support-callout-copy { color: rgba(255, 255, 255, .92); font-size: .94rem; margin: 0; max-width: 90ch; }
        .support-callout-action { display: inline-flex; flex-direction: column; align-items: flex-start; gap: .15rem; border: 0; border-radius: 18px; padding: .95rem 1.1rem; background: rgba(255, 255, 255, .14); color: #fff; font-weight: 800; text-align: left; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .22); transition: transform .16s ease, background .16s ease, box-shadow .16s ease; }
        .support-callout-action:hover { transform: translateY(-1px); background: rgba(255, 255, 255, .2); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .34), 0 10px 24px rgba(15, 23, 42, .18); }
        .support-callout-action small { color: rgba(255, 255, 255, .82); font-weight: 700; }
        @media (max-width: 991.98px) {
            .support-hero-grid, .support-grid, .support-hero-stats { grid-template-columns: 1fr; }
            .support-callout { grid-template-columns: 1fr; }
            .support-callout-action { width: 100%; }
        }
        body[data-theme="dark"] .support-surface,
        body[data-theme="dark"] .support-ticket-row,
        body[data-theme="dark"] .support-empty {
            border-color: var(--nps-theme-border);
            background: linear-gradient(180deg, var(--nps-theme-surface) 0%, var(--nps-theme-surface-soft) 100%);
            box-shadow: var(--nps-theme-shadow);
        }
        body[data-theme="dark"] .support-hero,
        body[data-theme="dark"] .support-stat {
            border-color: var(--nps-theme-border);
            background: linear-gradient(180deg, var(--nps-theme-surface) 0%, var(--nps-theme-surface-strong) 100%);
        }
        body[data-theme="dark"] .support-title-kicker,
        body[data-theme="dark"] .support-stat-label {
            color: #7ec0ff;
        }
        body[data-theme="dark"] .support-hero-title,
        body[data-theme="dark"] .support-stat-value,
        body[data-theme="dark"] .support-section-title,
        body[data-theme="dark"] .support-ticket-title {
            color: var(--nps-theme-text);
        }
        body[data-theme="dark"] .support-hero-copy,
        body[data-theme="dark"] .support-section-copy,
        body[data-theme="dark"] .support-stat-copy,
        body[data-theme="dark"] .support-ticket-sub,
        body[data-theme="dark"] .support-empty {
            color: var(--nps-theme-text-soft);
        }
        body[data-theme="dark"] .support-form-note {
            border-color: var(--nps-theme-border);
            background: rgba(34, 50, 71, 0.45);
            color: var(--nps-theme-text-soft);
        }
        body[data-theme="dark"] .support-quick-btn {
            border-color: var(--nps-theme-border);
            background: var(--nps-theme-surface-soft);
            color: var(--nps-theme-text);
        }
        body[data-theme="dark"] .support-quick-btn small {
            color: var(--nps-theme-text-soft);
        }
        body[data-theme="dark"] .support-upload-note {
            color: var(--nps-theme-text-soft);
        }
        body[data-theme="dark"] .support-upload-card {
            border-color: var(--nps-theme-border);
            background: var(--nps-theme-surface-soft);
        }
        body[data-theme="dark"] .support-upload-title {
            color: #7ec0ff;
        }
        body[data-theme="dark"] .support-upload-meta {
            color: var(--nps-theme-text);
        }
        body[data-theme="dark"] .support-upload-image,
        body[data-theme="dark"] .support-upload-pdf-wrap {
            border-color: var(--nps-theme-border);
            background: rgba(34, 50, 71, 0.45);
        }
        body[data-theme="dark"] .support-quick-btn:hover {
            border-color: #4397ff;
        }
        body[data-theme="dark"] .support-quick-btn.is-featured {
            border-color: #2563eb;
            background: linear-gradient(135deg, #0d3d88 0%, #1456c2 55%, #2f7de1 100%);
        }
        body[data-theme="dark"] .support-pill.is-status {
            background: rgba(52, 142, 255, 0.2);
            color: #9fd0ff;
        }
        body[data-theme="dark"] .support-pill.is-neutral {
            background: rgba(142, 160, 186, 0.2);
            color: var(--nps-theme-text-soft);
        }
        body[data-theme="dark"] .support-callout {
            background: linear-gradient(135deg, #0d3d88 0%, #1456c2 55%, #2f7de1 100%);
        }
        body[data-theme="dark"] .support-ticket-row:hover {
            border-color: #3a516e;
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.35);
        }
    </style>

    <div class="support-hub">
        @php
            $errorPrefill = is_array($errorPrefill ?? null) ? $errorPrefill : [];
            $prefillSubject = trim((string) ($errorPrefill['subject'] ?? ''));
            $prefillCategory = trim((string) ($errorPrefill['category'] ?? ''));
            $prefillPriority = trim((string) ($errorPrefill['priority'] ?? ''));
            $prefillMessage = trim((string) ($errorPrefill['message'] ?? ''));
        @endphp
        <section class="support-surface support-hero">
            <div class="support-hero-grid">
                <div>
                    <div class="support-title-kicker">Support & Trust</div>
                    <h1 class="support-hero-title">Central de tickets para atendimento, acompanhamento e histórico de suporte.</h1>
                    <p class="support-hero-copy">Abra chamados para problemas de conta, console, downloads, biblioteca e falhas do app. Cada ticket concentra o contexto, as respostas da equipe e o estado atual do atendimento.</p>
                </div>
                <div class="support-hero-stats">
                    <div class="support-stat">
                        <div class="support-stat-label">Tickets totais</div>
                        <div class="support-stat-value">{{ $tickets->total() }}</div>
                        <div class="support-stat-copy">Histórico consolidado da sua fila de suporte.</div>
                    </div>
                    <div class="support-stat">
                        <div class="support-stat-label">Status monitorados</div>
                        <div class="support-stat-value">{{ count($statuses) }}</div>
                        <div class="support-stat-copy">Fluxo entre suporte, usuário e encerramento.</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="support-grid">
            <section class="support-surface">
                <div class="card-body p-4 p-lg-4">
                    <div class="support-section-head">
                        <div>
                            <h2 class="support-section-title">Abrir novo ticket</h2>
                            <p class="support-section-copy">Descreva o problema com o máximo de contexto útil para reduzir tempo de triagem.</p>
                        </div>
                    </div>

                    <div class="support-form-note mb-3">
                        Informe o que estava fazendo, a versão do app, o device envolvido e qualquer mensagem de erro visível. Quanto melhor o relato inicial, menos iterações serão necessárias.
                    </div>
                    @if($prefillMessage !== '')
                        <div class="alert alert-warning border-0 shadow-sm mb-3" role="alert">
                            Detectamos um erro interno recente e já preenchemos o ticket com os dados técnicos para acelerar a conferência.
                        </div>
                    @endif

                    @if(!empty($quickTemplates))
                        <div class="support-quick-actions">
                            @foreach($quickTemplates as $templateKey => $template)
                                <button
                                    type="button"
                                    class="support-quick-btn"
                                    data-ticket-template="{{ $templateKey }}"
                                    data-ticket-subject="{{ $template['subject'] }}"
                                    data-ticket-category="{{ $template['category'] }}"
                                    data-ticket-priority="{{ $template['priority'] }}"
                                    data-ticket-message="{{ $template['message'] }}"
                                    @if(!empty($template['help_modal']))
                                        data-ticket-help-target="#supportTemplateHelpModal"
                                    @endif
                                >
                                    <span>{{ $template['label'] }}</span>
                                    <small>Aplica este modelo</small>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('support.tickets.store') }}" class="support-form-grid" enctype="multipart/form-data">
                        @csrf
                        <div>
                            <label class="form-label small fw-bold text-uppercase">Assunto</label>
                            <input type="text" name="subject" class="form-control" maxlength="160" required value="{{ old('subject', $prefillSubject) }}" data-ticket-field="subject">
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase">Categoria</label>
                                <select name="category" class="form-select" required data-ticket-field="category">
                                    @foreach($categories as $value => $label)
                                        <option value="{{ $value }}" @selected(old('category', $prefillCategory !== '' ? $prefillCategory : 'general') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-uppercase">Prioridade</label>
                                <select name="priority" class="form-select" required data-ticket-field="priority">
                                    @foreach($priorities as $value => $label)
                                        <option value="{{ $value }}" @selected(old('priority', $prefillPriority !== '' ? $prefillPriority : 'normal') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-uppercase">Descreva o problema</label>
                            <textarea name="message" rows="8" class="form-control" maxlength="5000" required data-ticket-field="message">{{ old('message', $prefillMessage) }}</textarea>
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-uppercase">Comprovante ou anexo</label>
                            <input type="file" name="attachment" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.webp,.txt,.log,.zip,.json" data-attachment-input>
                            <div class="support-upload-note">Permitido: imagem, PDF, TXT/LOG, ZIP ou JSON (max 10 MB).</div>
                            <div class="support-upload-preview" data-attachment-preview></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Criar ticket</button>
                    </form>
                </div>
            </section>

            <section class="support-surface">
                <div class="card-body p-4 p-lg-4">
                    <div class="support-section-head">
                        <div>
                            <h2 class="support-section-title">Meus tickets</h2>
                            <p class="support-section-copy">Acompanhe a fila aberta, veja prioridade, volume de mensagens e o último movimento de cada caso.</p>
                        </div>
                    </div>

                    <div class="support-ticket-list">
                        @forelse($tickets as $ticket)
                            <a href="{{ route('support.tickets.show', $ticket) }}" class="support-ticket-row">
                                <div class="support-ticket-top">
                                    <div>
                                        <div class="support-ticket-title">{{ $ticket->subject }}</div>
                                        <div class="support-ticket-sub">{{ $ticket->ticket_number }} • {{ $ticket->categoryLabel() }}</div>
                                    </div>
                                    <div class="support-ticket-sub text-end">{{ optional($ticket->last_message_at)->format('d/m/Y H:i') ?: '-' }}</div>
                                </div>
                                <div class="support-ticket-meta">
                                    <span class="support-pill is-status">{{ $ticket->statusLabel() }}</span>
                                    <span class="support-pill is-neutral">{{ $ticket->priorityLabel() }}</span>
                                    <span class="support-pill is-neutral">{{ $ticket->messages_count }} mensagens</span>
                                </div>
                            </a>
                        @empty
                            <div class="support-empty">Nenhum ticket criado ainda. Abra o primeiro chamado quando precisar de ajuda com conta, device, downloads ou bugs do app.</div>
                        @endforelse
                    </div>

                    @if($tickets->hasPages())
                        <div class="mt-4">{{ $tickets->links() }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-ticket-template]').forEach((button) => {
            button.addEventListener('click', () => {
                const subject = document.querySelector('[data-ticket-field="subject"]');
                const category = document.querySelector('[data-ticket-field="category"]');
                const priority = document.querySelector('[data-ticket-field="priority"]');
                const message = document.querySelector('[data-ticket-field="message"]');

                if (subject) subject.value = button.dataset.ticketSubject || '';
                if (category) category.value = button.dataset.ticketCategory || '';
                if (priority) priority.value = button.dataset.ticketPriority || 'normal';
                if (message) {
                    message.value = button.dataset.ticketMessage || '';
                    message.focus();
                    message.setSelectionRange(message.value.length, message.value.length);
                }

                const helpTarget = button.dataset.ticketHelpTarget;
                if (helpTarget && window.bootstrap?.Modal) {
                    const modalEl = document.querySelector(helpTarget);
                    if (modalEl) {
                        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                }
            });
        });

        const selectedTemplate = @json($selectedQuickTemplate ?? '');
        if (selectedTemplate) {
            document.querySelector(`[data-ticket-template="${selectedTemplate}"]`)?.click();
        }

        const formatSize = function (size) {
            const bytes = Number(size || 0);
            if (!bytes || bytes <= 0) return '-';
            if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2).replace('.', ',') + ' MB';
            if (bytes >= 1024) return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
            return bytes + ' B';
        };

        document.querySelectorAll('[data-attachment-input]').forEach((input) => {
            const preview = input.parentElement ? input.parentElement.querySelector('[data-attachment-preview]') : null;
            if (!preview) return;

            input.addEventListener('change', () => {
                const file = input.files && input.files[0] ? input.files[0] : null;
                if (!file) {
                    preview.innerHTML = '';
                    preview.classList.remove('is-visible');
                    return;
                }

                const isImage = file.type && file.type.indexOf('image/') === 0;
                const isPdf = file.type === 'application/pdf';
                const objectUrl = URL.createObjectURL(file);

                let content = '<div class="support-upload-card">';
                content += '<div class="support-upload-title">Pré-visualização local</div>';
                content += '<div class="support-upload-meta">' + (file.name || 'arquivo') + ' • ' + formatSize(file.size) + '</div>';

                if (isImage) {
                    content += '<img src="' + objectUrl + '" alt="' + (file.name || 'arquivo') + '" class="support-upload-image">';
                } else if (isPdf) {
                    content += '<div class="support-upload-pdf-wrap"><iframe src="' + objectUrl + '#toolbar=0" class="support-upload-pdf"></iframe></div>';
                }

                content += '</div>';

                preview.innerHTML = content;
                preview.classList.add('is-visible');
            });
        });
    </script>
@endsection
