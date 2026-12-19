import logging
import os
from platform.base_platform_adapter import BasePlatformAdapter

logger = logging.getLogger(__name__)

class WindowsAdapter(BasePlatformAdapter):
    def ensure_dependencies(self) -> bool:
        logger.info("Verificando dependências no Windows (Npcap)...")
        # TODO: Checar System32, SysWOW64 por wpcap.dll e Packet.dll
        # TODO: Se não encontrar, preparar instalação silenciosa
        return True

    def detect_network_permissions(self) -> bool:
        # No Windows, se Npcap estiver instalado, geralmente temos permissão.
        return True

    def start_relay_client(self, host: str, port: int):
        logger.info(f"Preparando lan-play no Windows para {host}:{port}")
        # TODO: lan-play-win64.exe --relay-server-addr {host}:{port}

    def stop_relay_client(self):
        logger.info("Parando relay client no Windows.")
