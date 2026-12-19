import asyncio
import logging
import sys
import os
import subprocess

logger = logging.getLogger(__name__)

def resource_path(relative_path):
    try:
        base_path = sys._MEIPASS
    except Exception:
        base_path = os.path.abspath(".")
    return os.path.join(base_path, relative_path)

class RelayProcess:
    def __init__(self):
        self.process = None
        self.is_running = False

    async def start(self, host, port):
        if self.is_running:
            logger.warning("Relay process já está rodando.")
            return

        logger.info(f"Iniciando relay process para {host}:{port}...")
        
        # Determina o binário correto baseado na plataforma
        binary_name = "lan-play.exe" if sys.platform == "win32" else "lan-play"
        binary_path = resource_path(os.path.join("resources", "bundled", "lan-play", binary_name))
        
        if not os.path.exists(binary_path):
            # Tenta encontrar no diretório de trabalho se não estiver no bundle
            binary_path = os.path.join(os.getcwd(), binary_name)
            if not os.path.exists(binary_path):
                logger.error(f"Binário lan-play não encontrado em: {binary_path}")
                return False

        try:
            # Comando: lan-play.exe --relay-server-addr host:port
            cmd = [binary_path, "--relay-server-addr", f"{host}:{port}"]
            
            logger.info(f"Executando: {' '.join(cmd)}")
            
            self.process = await asyncio.create_subprocess_exec(
                *cmd,
                stdout=asyncio.subprocess.PIPE,
                stderr=asyncio.subprocess.PIPE
            )
            
            self.is_running = True
            logger.info(f"Relay process iniciado (PID: {self.process.pid}).")
            return True
        except Exception as e:
            logger.error(f"Erro ao iniciar relay process: {e}")
            return False

    async def stop(self):
        if not self.is_running or not self.process:
            return
            
        logger.info("Parando relay process...")
        try:
            self.process.terminate()
            await self.process.wait()
        except Exception as e:
            logger.error(f"Erro ao parar processo: {e}")
            
        self.is_running = False
        self.process = None
        logger.info("Relay process parado.")

    def check_status(self):
        return self.is_running
