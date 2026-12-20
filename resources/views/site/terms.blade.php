@extends('layouts.landing')

@section('title', 'Termos de Serviço | NPShop')
@section('meta_description', 'Termos de Serviço da NPShop com regras de uso, responsabilidades e condições de acesso à plataforma.')
@section('canonical', route('terms'))

@section('landing_content')
<section class="section">
    <div class="landing-page-container">
        <div class="landing-card nintendo-card">
            <h1 class="nintendo-title mb-3">Termos de Serviço</h1>
            <p class="text-muted mb-4">Última atualização: {{ date('d/m/Y') }}</p>

            <section class="mb-4">
                <h2 class="h5 fw-bold">1. Introdução</h2>
                <p class="text-muted mb-0">Ao usar o NPShop, você concorda com as condições descritas neste documento.</p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">2. Uso da plataforma</h2>
                <ul class="text-muted mb-0 ps-3">
                    <li>Fornecer informações verdadeiras e atualizadas.</li>
                    <li>Utilizar a plataforma de forma legal e em conformidade com as políticas aplicáveis.</li>
                    <li>Manter a segurança de suas credenciais de acesso.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">3. Integrações de nuvem</h2>
                <p class="text-muted mb-0">As integrações com Google Drive e OneDrive são usadas somente para funcionalidades autorizadas pelo usuário.</p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold">4. Restrições</h2>
                <ul class="text-muted mb-0 ps-3">
                    <li>Práticas ilegais, fraude ou abuso de recursos.</li>
                    <li>Violação de direitos de terceiros.</li>
                    <li>Tentativas de acesso não autorizado a contas ou dados.</li>
                </ul>
            </section>

            <section class="mb-0">
                <h2 class="h5 fw-bold">5. Contato</h2>
                <p class="text-muted mb-0">Para suporte: <strong>suporte@example.com</strong>.</p>
            </section>
        </div>
    </div>
</section>
@endsection
