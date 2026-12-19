# Governança da Área Admin

## Objetivo
Separar a área administrativa por domínio de negócio para reduzir vazamento de dados, remover mistura entre finanças, suporte e infraestrutura, e permitir papéis específicos com permissões mínimas.

## Domínios

| Domínio | Permissões | Escopo |
| --- | --- | --- |
| `governance` | `admin.governance.view`, `admin.governance.manage` | Painel executivo, templates de e-mail e controles administrativos globais |
| `finance` | `admin.finance.view`, `admin.finance.manage` | Doações, metas, premium, custos e relatórios financeiros |
| `support` | `admin.support.view`, `admin.support.manage` | Device errors, links quebrados, push, realtime e request stats |
| `catalog` | `admin.catalog.view`, `admin.catalog.manage` | Jogos, catálogo, integridade de metadados e jobs IGDB/forwarders |
| `infra` | `admin.infra.view`, `admin.infra.manage` | Storage, Bunny, Hetzner, B2, torrents e verificações técnicas |
| `user_ops` | `admin.user_ops.view`, `admin.user_ops.manage` | Usuários, consoles, saves, shares e badges |
| `commercial` | `admin.commercial.view`, `admin.commercial.manage` | Ofertas monitoradas e superfícies comerciais |

## Matriz Inicial de Rotas

### Governance
- `admin.dashboard` -> `admin.governance.view`
- `admin.settings.mail` -> `admin.governance.view`
- `admin.settings.mail.update` -> `admin.governance.manage`
- `admin.settings.mail.send` -> `admin.governance.manage`

### Finance
- `admin.finance.dashboard` -> `admin.finance.view`
- `admin.donors.report` -> `admin.finance.view`
- `admin.premium-download-quotas` -> `admin.finance.view`
- `admin.settings` -> `admin.finance.view`
- `admin.settings.update` -> `admin.finance.manage`
- `admin.settings.lock-month` -> `admin.finance.manage`
- `admin.users.grants.premium-global` -> `admin.finance.manage`

### Support
- `admin.device-errors.*` -> `admin.support.view`
- `admin.broken-links.index` -> `admin.support.view`
- `admin.broken-links.resolve` -> `admin.support.manage`
- `admin.broken-links.restore` -> `admin.support.manage`
- `admin.broken-links.validate-user-reports.run` -> `admin.support.manage`
- `admin.push.broadcast` -> `admin.support.manage`
- `admin.push.subscriptions.index` -> `admin.support.view`
- `admin.push.subscriptions.remove` -> `admin.support.manage`
- `admin.realtime*` -> `admin.support.view`
- `admin.request.stats` -> `admin.support.view`

### Catalog
- `admin.games.*` -> `admin.catalog.view/manage`
- `admin.integrity` -> `admin.catalog.view`
- `admin.catalog.*` -> `admin.catalog.manage`

### Infra
- `admin.broken-links.bunny-integrity*` -> `admin.infra.view/manage`
- `admin.broken-links.verify-pfs0` -> `admin.infra.manage`
- `admin.scan-hetzner` -> `admin.infra.manage`
- `admin.scan-bunny` -> `admin.infra.manage`
- `admin.import-b2` -> `admin.infra.manage`
- `admin.torrents.*` -> `admin.infra.view/manage`

### User Ops
- `admin.users.index` -> `admin.user_ops.view`
- `admin.users.phantoms` -> `admin.user_ops.view`
- `admin.users.show` -> `admin.user_ops.view`
- `admin.users.account.update` -> `admin.user_ops.manage`
- `admin.users.consoles.*` -> `admin.user_ops.manage`
- `admin.users.games.*` -> `admin.user_ops.manage`
- `admin.users.saves.*` -> `admin.user_ops.manage`
- `admin.users.folders.*` -> `admin.user_ops.manage`
- `admin.users.shares.*` -> `admin.user_ops.manage`
- `admin.users.badges.*` -> `admin.user_ops.manage`

### Commercial
- `admin.offers.monitoring.*` -> `admin.commercial.view/manage`

## Problemas atuais ainda pendentes
- `user show` ainda mistura operações de usuário com dados financeiros e tokens de share na mesma tela.
- Rotas especiais `/gandalf` e `/aragorn` continuam fora da governança por domínio.
- A página `admin.settings` ainda mistura transparência financeira com storage.
- O dashboard executivo ainda expõe ações de catálogo e infraestrutura no mesmo contexto.

## Próximos passos
1. Quebrar `admin.users.show` em subtelas por permissão.
2. Separar `admin.settings` em `finance/settings` e `infra/storage`.
3. Migrar `/gandalf` e `/aragorn` para uma área de manutenção governada.
4. Substituir `super admin` como pré-requisito primário por roles específicas.
