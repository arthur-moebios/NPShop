# NPShop

> **Status: unmaintained / sem manutenção.** The original author no longer hosts or maintains this project. It is published as-is so anyone can study, fork and self-host it. / O autor original não hospeda nem mantém mais este projeto. Ele está publicado como está, para quem quiser estudar, fazer fork e hospedar por conta própria.

[English](#english) · [Português (Brasil)](#português-brasil)

---

## English

NPShop is the web backend and dashboard of the NPShop ecosystem for Nintendo Switch homebrew. It is a Laravel application that:

- connects to the user's Google Drive or OneDrive to back up and restore game saves;
- generates catalogs for Tinfoil and for the NPShop homebrew client;
- authorizes consoles and devices per user account;
- offers an admin area for the catalog, users, support tickets, donations and infrastructure.

### What is in this repository

| Path | Contents |
| --- | --- |
| `app/`, `config/`, `routes/`, `resources/`, `database/` | Laravel 10 application (PHP 8.1+) |
| `backend-relay/` | C++ LDN relay server used by NPShop Online (LAN play over the internet) |
| `npshop-online-companion/` | Python desktop companion for NPShop Online |
| `mobile/` | Flutter mobile app |
| `protocol/`, `docs/` | Protocol notes and technical documentation |

The Switch client lives in the companion repository **NPShopSwitch**.

### Running it yourself

1. `composer install` and `npm install && npm run build`
2. Create a `.env` file, then run `php artisan key:generate` and `php artisan migrate`
3. Fill in the integrations you want to use. Every credential is read from the environment; none ships with the code:
   - Google: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_PICKER_API_KEY`, `GOOGLE_PICKER_CLIENT_ID`
   - OneDrive / Microsoft: `ONEDRIVE_CLIENT_ID`, `ONEDRIVE_CLIENT_SECRET`
   - Backblaze B2: `B2_KEY_ID`, `B2_APP_KEY`
   - Mercado Pago: `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_PUBLIC_KEY`
   - E-mail: `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`
   - Optional: `NUVEMFISCAL_CLIENT_ID`, `NUVEMFISCAL_CLIENT_SECRET`, `CPANEL_USER`, `CPANEL_PASSWORD`, `CPANEL_DOMAIN`, `CATALOG_HTTP_USER_AGENT`
   - Seeder: `SEED_SUPER_ADMIN_EMAIL`, `SEED_SUPER_ADMIN_PASSWORD`

See `config/services.php` for the full list. The original domain was removed: default URLs use the reserved placeholder `example.com` (`cdn.example.com` for the CDN). Set `APP_URL`, `NSP_MANIFEST_CDN_BASE_URL` and the other URLs to your own domains, and search the code for `example.com`. Expect to fix things: the code was written for one specific deployment and is no longer tested against it.

### License

GPL-3.0. See `LICENSE`. Third-party front-end assets under `public/` keep their own licenses.

---

## Português (Brasil)

O NPShop é o backend web e o painel do ecossistema NPShop para homebrew de Nintendo Switch. É uma aplicação Laravel que:

- conecta ao Google Drive ou ao OneDrive do usuário para fazer backup e restaurar saves;
- gera catálogos para o Tinfoil e para o cliente homebrew do NPShop;
- autoriza consoles e dispositivos por conta de usuário;
- oferece uma área administrativa para catálogo, usuários, chamados de suporte, doações e infraestrutura.

### O que tem neste repositório

| Caminho | Conteúdo |
| --- | --- |
| `app/`, `config/`, `routes/`, `resources/`, `database/` | Aplicação Laravel 10 (PHP 8.1+) |
| `backend-relay/` | Servidor relay LDN em C++ usado pelo NPShop Online (LAN play pela internet) |
| `npshop-online-companion/` | Companion desktop em Python para o NPShop Online |
| `mobile/` | App mobile em Flutter |
| `protocol/`, `docs/` | Notas de protocolo e documentação técnica |

O cliente do Switch fica no repositório **NPShopSwitch**.

### Como rodar por conta própria

1. `composer install` e `npm install && npm run build`
2. Crie um arquivo `.env`, depois rode `php artisan key:generate` e `php artisan migrate`
3. Preencha as integrações que quiser usar. Toda credencial vem do ambiente; nenhuma acompanha o código:
   - Google: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_PICKER_API_KEY`, `GOOGLE_PICKER_CLIENT_ID`
   - OneDrive / Microsoft: `ONEDRIVE_CLIENT_ID`, `ONEDRIVE_CLIENT_SECRET`
   - Backblaze B2: `B2_KEY_ID`, `B2_APP_KEY`
   - Mercado Pago: `MERCADOPAGO_ACCESS_TOKEN`, `MERCADOPAGO_PUBLIC_KEY`
   - E-mail: `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`
   - Opcionais: `NUVEMFISCAL_CLIENT_ID`, `NUVEMFISCAL_CLIENT_SECRET`, `CPANEL_USER`, `CPANEL_PASSWORD`, `CPANEL_DOMAIN`, `CATALOG_HTTP_USER_AGENT`
   - Seeder: `SEED_SUPER_ADMIN_EMAIL`, `SEED_SUPER_ADMIN_PASSWORD`

A lista completa está em `config/services.php`. O domínio original foi removido: as URLs padrão usam o placeholder reservado `example.com` (`cdn.example.com` para o CDN). Configure `APP_URL`, `NSP_MANIFEST_CDN_BASE_URL` e as demais URLs com os seus domínios, e procure `example.com` no código. Conte com ajustes: o código foi escrito para uma instalação específica e não é mais testado nela.

### Licença

GPL-3.0. Veja `LICENSE`. Os assets de front-end de terceiros em `public/` mantêm as próprias licenças.
