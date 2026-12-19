<p>Ola {{ $name }},</p>

<p>Seu perfil foi liberado como <strong>Divulgador</strong> no NPShop.</p>

<p>
    A partir de agora voce pode compartilhar seu codigo/link de referral, acompanhar cadastros e
    vendas no seu dashboard, e fortalecer sua comunidade com beneficios exclusivos.
</p>

<p><strong>Como funciona o programa:</strong></p>
<ul>
    <li>Compartilhe seu link de convite e seu codigo de referral.</li>
    <li>Usuarios indicados recebem vantagem no checkout quando aplicavel.</li>
    <li>Voce acumula comissao por compras aprovadas geradas pelo seu referral.</li>
    <li>Seu desempenho fica visivel no dashboard de divulgador.</li>
</ul>

<p>
    <strong>Seu codigo:</strong> {{ $referralCode !== '' ? $referralCode : 'sera gerado automaticamente no painel' }}<br>
    <strong>Seu link:</strong> <a href="{{ $referralLink }}">{{ $referralLink }}</a>
</p>

<p>
    Configure seu perfil de criador para divulgar melhor seu canal e materiais:
    <a href="{{ $settingsUrl }}">Editar perfil de criador</a>
</p>

<p>
    Acesse sua area exclusiva:
    <a href="{{ $creatorDashboardUrl }}">Dashboard de Divulgador</a>
</p>

<p>Bem-vindo ao programa de divulgacao NPShop.</p>

