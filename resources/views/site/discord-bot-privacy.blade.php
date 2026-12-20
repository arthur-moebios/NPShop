@extends('layouts.landing')

@section('title', 'Política de Privacidade do Bot Discord | NPShop')
@section('meta_description', 'Política de Privacidade do Bot Discord da NPShop para sincronização de cargos e verificação de vínculo de conta.')
@section('canonical', route('discord.bot.privacy'))

@section('landing_content')
<section class="section">
    <div class="landing-page-container">
        <div class="landing-card nintendo-card">
            <h1 class="nintendo-title mb-3">Política de Privacidade do Bot Discord (NPShop)</h1>
            <p class="text-muted mb-4">Última atualização: {{ date('d/m/Y') }}</p>

            <section class="mb-4">
                <h2 class="h5 fw-bold">1. Finalidade</h2>
                <p class="text-muted mb-0">O bot é utilizado para verificar vínculo de conta Discord com usuário NPShop e gerenciar cargos automáticos no servidor oficial.</p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">2. Dados tratados</h2>
                <ul class="text-muted mb-0 ps-3">
                    <li>ID do usuário no Discord (Discord User ID).</li>
                    <li>ID do servidor e IDs de cargos necessários para sincronização.</li>
                    <li>Status de elegibilidade interna (ex.: beta tester e premium) para atribuição de cargos.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">3. O que não coletamos</h2>
                <p class="text-muted mb-0">Não coletamos conteúdo de mensagens privadas, histórico de chat, áudio ou dados além do necessário para identificação e sincronização de cargo.</p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">4. Uso e retenção</h2>
                <p class="text-muted mb-0">Os dados são usados exclusivamente para autenticação social, verificação de membro no servidor e reconciliação de cargos. Os dados permanecem enquanto a conta estiver ativa ou conforme exigência legal.</p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">5. Compartilhamento</h2>
                <p class="text-muted mb-0">Não vendemos dados pessoais. O compartilhamento ocorre apenas com os provedores estritamente necessários para operar a integração (Discord e infraestrutura da NPShop).</p>
            </section>

            <section class="mb-0">
                <h2 class="h5 fw-bold">6. Contato</h2>
                <p class="text-muted mb-0">Dúvidas e solicitações: <strong>suporte@example.com</strong>.</p>
            </section>
        </div>
    </div>
</section>
@endsection

