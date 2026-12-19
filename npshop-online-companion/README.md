# NPShop Online Companion

O **NPShop Online Companion** é um aplicativo desktop multiplataforma responsável por automatizar toda a conexão LAN/LDN entre o Nintendo Switch e o backend da NPShop.

O objetivo deste aplicativo é proporcionar uma experiência amigável e invisível para o usuário final, com o objetivo de gerenciar o relay próprio, matchmaking, automação de conexão e gerenciamento de salas.

## Arquitetura

O projeto segue uma arquitetura modular que separa:
- **Core:** Toda a lógica compartilhada, independente de sistema operacional (networking, auth, API, etc).
- **Platform Adapters:** Adaptações específicas de cada sistema (Windows, macOS, Linux) como checagem de dependências (Npcap/libpcap) e permissões.
- **UI:** Interface do usuário, totalmente desacoplada da lógica core.

## Instalação (Desenvolvimento)

1. Clone o repositório ou navegue até a pasta:
   ```bash
   cd npshop-online-companion
   ```

2. Crie e ative um ambiente virtual:
   - **Windows:**
     ```bash
     python -m venv .venv
     .venv\Scripts\activate
     ```
   - **Linux/macOS:**
     ```bash
     python -m venv .venv
     source .venv/bin/activate
     ```

3. Instale as dependências:
   ```bash
   pip install -r requirements.txt
   ```

## Execução

```bash
python app.py
```

## TODOs e Roadmap

- [x] Criação da estrutura base e MVC
- [x] Mock Mode e telas de Login / Dashboard inicial
- [ ] Integração real com o backend Laravel (`/api/consoles/ldn-relay/assignment/pull`)
- [ ] Implementação de instalação silenciosa do Npcap no Windows
- [ ] Construção dos binários finais multiplataforma (PyInstaller)
- [ ] Automação do relay cliente com `lan-play`
- [ ] Auto updater e suporte futuro a websocket realtime

