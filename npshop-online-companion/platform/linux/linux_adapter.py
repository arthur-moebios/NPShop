import logging
from platform.base_platform_adapter import BasePlatformAdapter

logger = logging.getLogger(__name__)

class LinuxAdapter(BasePlatformAdapter):
    def ensure_dependencies(self) -> bool:
        logger.info("Verificando dependências no Linux (libpcap)...")
        # TODO: Checar libpcap
        return True

    def detect_network_permissions(self) -> bool:
        logger.info("Verificando permissões de rede (CAP_NET_RAW / sudo)...")
        # TODO: Checar capability
        return True

    def start_relay_client(self, host: str, port: int):
        logger.info(f"Preparando lan-play no Linux para {host}:{port}")

    def stop_relay_client(self):
        logger.info("Parando relay client no Linux.")
