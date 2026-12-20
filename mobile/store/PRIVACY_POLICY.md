# Política de Privacidade — NPShop

_Última atualização: 26/06/2026_

Esta política descreve como o aplicativo **NPShop** (Android/iOS) coleta, usa e
protege os dados dos usuários. O app é o cliente móvel do serviço NPShop
(https://example.com).

## 1. Dados que coletamos
- **Conta:** e-mail e nome, usados para autenticar você via token (Laravel Sanctum).
- **Conteúdo da conta:** sua biblioteca de jogos, saves, conquistas, badges e
  atividade social vinculados à sua conta no NPShop.
- **Dados técnicos mínimos:** logs de requisição padrão do servidor (endereço IP,
  data/hora) para segurança e funcionamento — tratados no backend, não pelo app.

O app **não** coleta localização, contatos, identificadores de publicidade, nem
acessa câmera, microfone ou arquivos do dispositivo.

## 2. Como usamos os dados
- Autenticar o acesso e manter sua sessão.
- Exibir sua biblioteca, perfil, conquistas e o feed de atividade.
- Operar e melhorar o serviço.

Não vendemos dados pessoais e não usamos os dados para publicidade de terceiros.

## 3. Armazenamento no dispositivo
O token de autenticação é guardado de forma segura no dispositivo
(Keychain no iOS, Keystore/EncryptedSharedPreferences no Android) através do
pacote `flutter_secure_storage`. Ao sair (logout), o token é **revogado no
servidor** e removido do dispositivo.

## 4. Compartilhamento
Os dados trafegam apenas entre o app e os servidores do NPShop, sempre por HTTPS.
Não compartilhamos dados com terceiros, exceto quando exigido por lei.

## 5. Retenção e exclusão
Seus dados permanecem enquanto sua conta existir. Para solicitar exclusão da
conta e dos dados associados, entre em contato pelo e-mail abaixo ou pelas
configurações da conta no site.

## 6. Segurança
Usamos HTTPS, tokens revogáveis e armazenamento seguro no dispositivo. Nenhum
método é 100% infalível, mas adotamos práticas padrão da indústria.

## 7. Crianças
O app não é direcionado a menores de 13 anos e não coleta intencionalmente dados
dessa faixa etária.

## 8. Alterações
Podemos atualizar esta política. Mudanças relevantes serão comunicadas no app ou
no site, com a data de atualização revista acima.

## 9. Contato
Dúvidas ou solicitações: **<support-email>** — ou https://example.com.

> **Para publicar:** hospede este texto em uma URL pública (ex.:
> `https://example.com/privacidade`) e informe essa URL nas fichas da Play Store
> e App Store. Ambas as lojas exigem uma política de privacidade acessível.
