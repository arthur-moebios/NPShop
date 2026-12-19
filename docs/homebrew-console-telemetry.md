# Homebrew Console Telemetry Spec

Objetivo: manter `device_id` como identificador técnico estável e usar o nome amigável reportado pelo console como identidade principal na UI.

## Prioridade de identidade

1. `device_id`
   Valor técnico e estável. Deve continuar sendo enviado em toda requisição autenticada.
2. `X-Console-Name`
   Nome amigável principal do console. Deve refletir exatamente o nome apresentado ao usuário no ecossistema Nintendo, quando disponível.
3. `X-Account-Display-Name`
   Nome do perfil/conta ativa no console, quando aplicável.
4. `X-Console-Bluetooth-Name`
   Nome Bluetooth/publicado pelo aparelho. Serve como apoio quando o nome amigável principal não estiver disponível.

## Headers recomendados

### Identidade

- `X-Device-ID`: identificador único do aparelho
- `X-Console-Name`: nome amigável do console
- `X-Console-Friendly-Name`: alias aceito como fallback
- `X-Console-Nickname`: alias aceito como fallback
- `X-Account-Display-Name`: nome do usuário/perfil visto no console
- `X-Console-Account-Name`: alias aceito como fallback
- `X-Console-Bluetooth-Name`: nome Bluetooth do aparelho
- `X-Console-Bt-Name`: alias aceito como fallback
- `X-Console-Serial`: serial do aparelho

### Hardware e sistema

- `X-Console-Platform`: plataforma reportada
- `X-Console-Product-Code`: código de produto Nintendo, ex.: `HAC`
- `X-Console-PC`: alias aceito como fallback
- `X-Console-Model`: `Padrão`, `Lite`, `OLED` ou identificador equivalente
- `X-Console-Revision`: revisão de hardware
- `X-Console-Is-Lite`: `true|false`
- `X-Console-Is-OLED`: `true|false`
- `X-Console-HOS`: versão amigável do sistema
- `X-Console-HOS-Raw`: versão bruta do sistema
- `X-Console-Firmware`: firmware resumido
- `X-Console-Firmware-Title`: título legível do firmware
- `X-Console-Firmware-Platform`: plataforma/branch do firmware
- `X-Console-Region`: região do aparelho
- `X-Console-Language`: idioma ativo
- `X-Console-Theme`: tema ativo

### Estado da sessão

- `X-Console-Mode`: modo atual do console
- `X-Console-Play-Mode`: alias aceito como fallback
- `X-Console-Is-Docked`: `true|false`
- `X-Console-Docked`: alias aceito como fallback
- `X-Console-Battery`: bateria atual em percentual
- `X-Console-Battery-Percent`: alias aceito como fallback
- `X-Console-Is-Charging`: `true|false`
- `X-Console-Network-Type`: wifi/ethernet/offline
- `X-Console-Wifi-Strength`: intensidade do sinal

### Jogo ativo e armazenamento

- `X-Console-Active-Title-Id`: title id em execução
- `X-Console-Active-Title-Name`: nome do jogo em execução
- `X-Console-Memory-Free`: memória livre em bytes
- `X-Console-Storage-Free`: armazenamento interno livre em bytes
- `X-Console-Sd-Free`: SD livre em bytes

### Ambiente homebrew

- `X-Console-CFW`: distribuição CFW
- `X-Console-CFW-Version`: versão da CFW
- `X-Console-Loader`: loader/app de origem

### Cores de controle

- `X-Joycon-Left-Main`: cor principal do Joy-Con esquerdo
- `X-Joycon-Left-Sub`: cor secundária do Joy-Con esquerdo
- `X-Joycon-Right-Main`: cor principal do Joy-Con direito
- `X-Joycon-Right-Sub`: cor secundária do Joy-Con direito
- `X-Controller-Left-Main`: alias aceito como fallback
- `X-Controller-Left-Sub`: alias aceito como fallback
- `X-Controller-Right-Main`: alias aceito como fallback
- `X-Controller-Right-Sub`: alias aceito como fallback
- `X-Controller-Main`: fallback para controle único
- `X-Controller-Sub`: fallback para controle único

### Convenção Nintendo do ícone de conta

Se o homebrew conseguir extrair os mesmos valores usados pela Nintendo para o ícone de console, enviar também:

- `X-Console-Hms-Display`: cor do display
- `X-Console-Hms-Main`: cor principal do corpo do console
- `X-Console-Hms-Sub`: cor secundária/detalhe do corpo
- `X-Console-Hms-Bezel`: cor da moldura da tela
- `X-Console-Lc-Main`: cor principal do Joy-Con esquerdo
- `X-Console-Lc-Sub`: cor secundária do Joy-Con esquerdo
- `X-Console-Rc-Main`: cor principal do Joy-Con direito
- `X-Console-Rc-Sub`: cor secundária do Joy-Con direito

Exemplo real de URL Nintendo:

- `pc=HAC`
- `hmsDisplay=555555`
- `hmsMain=323232`
- `hmsSub=ffffff`
- `hmsBezel=000000`
- `lcMain=0ab9e6`
- `lcSub=001e1e`
- `rcMain=ff3c28`
- `rcSub=1e0a0a`

Exemplo de console com Joy-Con mistos:

- `pc=HAD`
- `hmsDisplay=555555`
- `hmsMain=323232`
- `hmsSub=ffffff`
- `hmsBezel=000000`
- `lcMain=0ab9e6`
- `lcSub=001e1e`
- `rcMain=1edc00`
- `rcSub=002800`

Exemplo alternativo de mix com Joy-Con Splatoon:

- `pc=HAD`
- `hmsDisplay=555555`
- `hmsMain=323232`
- `hmsSub=ffffff`
- `hmsBezel=000000`
- `lcMain=ff3278`
- `lcSub=28001e`
- `rcMain=ff3c28`
- `rcSub=1e0a0a`

Esses campos são o melhor alvo para deixar o ícone do console fiel ao que aparece na conta Nintendo.

Fallback visual padrão recomendado quando esses campos não existirem:

- `pc=HAC`
- `hmsDisplay=555555`
- `hmsMain=323232`
- `hmsSub=ffffff`
- `hmsBezel=000000`
- `lcMain=0ab9e6`
- `lcSub=001e1e`
- `rcMain=ff3c28`
- `rcSub=1e0a0a`

## Opções validadas no endpoint de ícone

Validadas por resposta `200` do endpoint `https://wb.lp1.chameleon.srv.nintendo.net/img`:

### Product codes aceitos

- `HAC`
- `HAD`
- `HDH`
- `HEG`
- `BEE`
- `OSM`

### Product codes rejeitados nos testes

- `HAT`
- `HAW`
- `XAW`

### Tamanhos aceitos

- `size=s`
- `size=m`

### Tamanho rejeitado nos testes

- `size=l`

Observação:

- `HAC`, `HDH`, `HEG` e `BEE` são consistentes com famílias de hardware Nintendo documentadas.
- `HAD` e `OSM` foram aceitos pelo endpoint, mas exigem cuidado de interpretação na UI quando não houver documentação pública clara associada ao fluxo de consoles.

## Formato dos valores de cor

Preferência:

1. nome legível: `Neon Blue`
2. hex: `#00bde3`
3. rgb: `0,189,227`

Evitar valores inconsistentes. Se enviar hex com alpha, o backend já reduz para RGB.

## Regras práticas

- Enviar todos os headers em todas as chamadas autenticadas relevantes.
- Se um campo não existir no aparelho, omitir o header.
- Não substituir `device_id` por nome amigável. Os dois devem coexistir.
- `X-Console-Name` deve ser tratado como a fonte principal de exibição da UI.
- Se houver múltiplos nomes possíveis, priorizar o nome que o usuário reconhece em “Minha Conta”/configuração Nintendo.

## Estado atual do backend

Já preparado para consumir:

- nome amigável do console
- nome de conta/perfil
- nome Bluetooth
- modelo e revisão
- bateria, docked, charging
- região, idioma, tema
- CFW e loader
- title ativo
- métricas básicas de armazenamento
- cores detalhadas dos Joy-Con

Arquivo principal de ingestão:

- `app/Services/ConsoleStateIngestor.php`
