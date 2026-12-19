from abc import ABC, abstractmethod

class BasePlatformAdapter(ABC):
    @abstractmethod
    def ensure_dependencies(self) -> bool:
        """Verifica se todas as dependências estão instaladas e permissões concedidas."""
        pass

    @abstractmethod
    def detect_network_permissions(self) -> bool:
        """Verifica permissões de rede específicas da plataforma."""
        pass

    @abstractmethod
    def start_relay_client(self, host: str, port: int):
        """Inicia o processo do relay client com as peculiaridades da plataforma."""
        pass

    @abstractmethod
    def stop_relay_client(self):
        """Para o relay client de forma segura."""
        pass
