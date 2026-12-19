@php
    $logo = url('assets/logo.png');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.analytics.gtag')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NPShop - {{ __('Conheça nossos Planos') }}</title>
    <link rel="icon" type="image/png" href="{{ $logo }}">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #a855f7;
            --accent: #f43f5e;
            --glass: rgba(255, 255, 255, 0.08);
            --glass-border: rgba(255, 255, 255, 0.12);
            --toad: #ec4899;
            --yoshi: #22c55e;
            --mario: #ef4444;
            --star: #eab308;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at top left, #1e1b4b 0%, #0f172a 100%);
            color: #f8fafc;
            min-height: 100vh;
            margin: 0;
            padding: 40px 20px;
            overflow-x: hidden;
        }

        .ambient-orb {
            position: absolute;
            width: 600px;
            height: 600px;
            filter: blur(100px);
            z-index: -1;
            opacity: 0.2;
            border-radius: 50%;
        }
        .orb-1 { background: var(--primary); top: -200px; left: -200px; }
        .orb-2 { background: var(--secondary); bottom: -200px; right: 20%; }

        .container-custom {
            max-width: 1200px;
            margin: 0 auto;
        }

        .hero-section {
            text-align: center;
            padding: 60px 0;
            animation: fadeInDown 0.8s ease-out;
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        h1 {
            font-weight: 800;
            font-size: 3.5rem;
            letter-spacing: -2px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #fff 0%, #94a3b8 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-desc {
            font-size: 1.25rem;
            color: #94a3b8;
            max-width: 800px;
            margin: 0 auto 40px;
            line-height: 1.6;
        }

        /* Comparison Table */
        .comparison-container {
            background: var(--glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 32px;
            padding: 40px;
            margin-bottom: 80px;
            overflow-x: auto;
        }

        .table {
            color: white;
            border-color: var(--glass-border);
            margin-bottom: 0;
        }

        .table th {
            border-top: none;
            padding: 30px 20px;
            font-size: 1.2rem;
            font-weight: 800;
            text-align: center;
            vertical-align: middle;
        }

        .table td {
            padding: 20px;
            text-align: center;
            vertical-align: middle;
            border-color: var(--glass-border);
            font-weight: 500;
            color: #cbd5e1;
        }

        .feature-name {
            text-align: left !important;
            font-weight: 700 !important;
            color: #fff !important;
            width: 30%;
        }

        .check-icon { color: var(--yoshi); font-size: 1.2rem; }
        .times-icon { color: var(--mario); font-size: 1.2rem; }

        .plan-header-icon {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
        }

        /* Cards for Mobile */
        .plan-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 60px;
        }

        .plan-card {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 35px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .plan-card:hover {
            transform: translateY(-10px);
            border-color: rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.05);
        }

        .plan-card.featured {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
        }

        .btn-subscribe {
            display: inline-block;
            width: 100%;
            padding: 15px;
            border-radius: 14px;
            font-weight: 700;
            text-transform: uppercase;
            text-decoration: none;
            transition: all 0.3s;
            margin-top: 20px;
            text-align: center;
        }

        .btn-free { background: rgba(255,255,255,0.1); color: white; border: 1px solid var(--glass-border); }
        .btn-paid { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; border: none; }

        .btn-subscribe:hover {
            transform: scale(1.02);
            filter: brightness(1.1);
            color: white;
        }

        /* Detailed Section */
        .detail-section {
            padding: 80px 0;
            border-top: 1px solid var(--glass-border);
        }

        .detail-row {
            display: flex;
            align-items: center;
            gap: 60px;
            margin-bottom: 100px;
        }

        .detail-row:nth-child(even) { flex-direction: row-reverse; }

        .detail-img {
            flex: 1;
            background: var(--glass);
            border-radius: 32px;
            padding: 40px;
            border: 1px solid var(--glass-border);
            text-align: center;
        }

        .detail-img i {
            font-size: 8rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .detail-content { flex: 1; }

        .detail-content h2 {
            font-weight: 800;
            font-size: 2.5rem;
            margin-bottom: 25px;
        }

        .detail-content p {
            font-size: 1.1rem;
            color: #94a3b8;
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .feature-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--glass-border);
            padding: 8px 16px;
            border-radius: 100px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-right: 10px;
            margin-bottom: 10px;
        }

        .footer {
            text-align: center;
            padding: 60px 0;
            color: #64748b;
            border-top: 1px solid var(--glass-border);
        }

        @media (max-width: 991px) {
            .detail-row { flex-direction: column !important; gap: 40px; }
            h1 { font-size: 2.5rem; }
        }
    </style>
</head>
<body>
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>

    <div class="container-custom">
        <div class="hero-section">
            <img src="{{ $logo }}" alt="NPShop" width="80" class="mb-4">
            <h1>Escolha seu Nível de Poder</h1>
            <p class="hero-desc">Descubra qual plano se adapta melhor às suas necessidades e tenha acesso ao download instantâneo via CDN Premium.</p>
        </div>

        <!-- Comparison Table -->
        <div class="comparison-container d-none d-lg-block">
            <table class="table">
                <thead>
                    <tr>
                        <th class="feature-name">Funcionalidades</th>
                        <th>
                            <span class="plan-header-icon">🍄</span>
                            <span class="color-toad">Plano Toad</span>
                        </th>
                        <th>
                            <span class="plan-header-icon">🦖</span>
                            <span class="color-yoshi">Plano Yoshi</span>
                        </th>
                        <th>
                            <span class="plan-header-icon">👨‍🔧</span>
                            <span class="color-mario">Plano Mario</span>
                        </th>
                        <th>
                            <span class="plan-header-icon">⭐</span>
                            <span class="color-star">Super Star</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="feature-name">Acesso ao CDN Premium</td>
                        <td><i class="fas fa-times times-icon"></i></td>
                        <td><i class="fas fa-check check-icon"></i></td>
                        <td><i class="fas fa-check check-icon"></i></td>
                        <td><i class="fas fa-check check-icon"></i></td>
                    </tr>
                    <tr>
                        <td class="feature-name">Experiência de Download</td>
                        <td>Padrão</td>
                        <td>Aprimorada</td>
                        <td>Prioritária</td>
                        <td>Máxima</td>
                    </tr>
                    <tr>
                        <td class="feature-name">Downloads Simultâneos</td>
                        <td>1 por vez</td>
                        <td>Ilimitado</td>
                        <td>Ilimitado</td>
                        <td>Ilimitado</td>
                    </tr>
                    <tr>
                        <td class="feature-name">Badge de Apoiador</td>
                        <td>Padrão</td>
                        <td>Selo Yoshi</td>
                        <td>Selo Mario Gold</td>
                        <td>Selo Super Star</td>
                    </tr>
                    <tr>
                        <td class="feature-name">Suporte via Comunidade</td>
                        <td><i class="fas fa-check check-icon"></i></td>
                        <td><i class="fas fa-check check-icon"></i></td>
                        <td><i class="fas fa-check check-icon"></i></td>
                        <td>Prioritário</td>
                    </tr>
                    <tr>
                        <td class="feature-name">Investimento</td>
                        <td>Totalmente Grátis</td>
                        <td>19,90 coins / ano</td>
                        <td>49,90 coins / ano</td>
                        <td>99,90 coins / ano</td>
                    </tr>
                    <tr>
                        <td class="feature-name"></td>
                        <td><a href="{{ route('home') }}" class="btn-subscribe btn-free">Usar Agora</a></td>
                        <td><a href="{{ route('donate.public') }}" class="btn-subscribe btn-paid">Assinar</a></td>
                        <td><a href="{{ route('donate.public') }}" class="btn-subscribe btn-paid">Assinar</a></td>
                        <td><a href="{{ route('donate.public') }}" class="btn-subscribe btn-paid">Assinar</a></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Detail Sections -->
        <div class="detail-section">
            <div class="detail-row">
                <div class="detail-img">
                    <i class="fas fa-cloud-download-alt"></i>
                </div>
                <div class="detail-content">
                    <div class="feature-pill"><i class="fas fa-bolt"></i> Alta Velocidade</div>
                    <h2>Infraestrutura Premium CDN</h2>
                    <p>O CDN (Content Delivery Network) da NPShop é uma rede de servidores estrategicamente localizados para garantir que seus downloads sejam o mais rápidos possível, independentemente de onde você esteja. Com o plano pago, você pula as filas de processamento e tem largura de banda dedicada.</p>
                    <div class="d-flex flex-wrap">
                        <span class="feature-pill">Hardware NVMe</span>
                        <span class="feature-pill">Latência Reduzida</span>
                        <span class="feature-pill">Uptime 99.9%</span>
                    </div>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-img">
                    <i class="fas fa-users"></i>
                </div>
                <div class="detail-content">
                    <div class="feature-pill"><i class="fas fa-heart"></i> Sustentabilidade</div>
                    <h2>Totalmente Focado na Comunidade</h2>
                    <p>Ao contrário de outros serviços, a NPShop não visa lucro. Todo o valor arrecadado com os planos é reinvestido diretamente na infraestrutura: pagamento de servidores, proxies, largura de banda e armazenamento em nuvem. Cada assinatura ajuda a manter o serviço gratuito vivo para quem não pode pagar.</p>
                    <div class="d-flex flex-wrap">
                        <span class="feature-pill">Custo Real</span>
                        <span class="feature-pill">Transparência</span>
                        <span class="feature-pill">Sem Lucro</span>
                    </div>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-img">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="detail-content">
                    <div class="feature-pill"><i class="fas fa-calendar-check"></i> Sem Surpresas</div>
                    <h2>Planos Anuais e Seguros</h2>
                    <p>Nossos planos são anuais para garantir estabilidade. Você paga uma única vez e tem seu acesso garantido por 365 dias, sem cobranças automáticas no cartão, sem renovações indesejadas e com total controle sobre sua conta. Utilizamos o Mercado Pago para garantir a segurança total da sua transação.</p>
                    <div class="d-flex flex-wrap">
                        <span class="feature-pill">PIX Instantâneo</span>
                        <span class="feature-pill">Sem Mensalidade</span>
                        <span class="feature-pill">Acesso Garantido</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mb-5">
            <h2 class="fw-bold fs-1 mb-4">Pronto para começar?</h2>
            <div class="d-flex justify-content-center gap-3">
                <a href="{{ route('donate.public') }}" class="btn btn-primary btn-lg px-5 py-3 rounded-pill fw-bold">Ver Preços e Assinar</a>
                <a href="{{ route('home') }}" class="btn btn-outline-light btn-lg px-5 py-3 rounded-pill fw-bold">Voltar ao Início</a>
            </div>
        </div>

        <div class="footer">
            <p>&copy; 2023 - 2026 NPShop. Todos os direitos reservados. Feito com <i class="fas fa-heart text-danger"></i> pela comunidade.</p>
        </div>
    </div>
</body>
</html>

