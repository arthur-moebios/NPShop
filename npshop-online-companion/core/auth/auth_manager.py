import asyncio
import logging
import secrets
import webbrowser
import httpx
import json
import os
from core.settings.config import MOCK_MODE, SESSION_FILE

logger = logging.getLogger(__name__)

class AuthManager:
    def __init__(self):
        self.is_authenticated = False
        self.token = None
        self.user_data = None
        self.is_admin = False
        self.api_base_url = "https://example.com"
        self.load_saved_session()

    async def login(self):
        logger.info(f"Iniciando fluxo de login via navegador...")
        
        if MOCK_MODE:
            await asyncio.sleep(1) # Simula delay de rede
            self.is_authenticated = True
            self.token = "mock_jwt_token_123"
            self.user_data = {"name": "Jogador Mock", "email": "mock@example.com"}
            logger.info("Login mockado com sucesso.")
            return True, "Login realizado com sucesso (Mock)."
            
        # Fluxo real via browser
        login_token = secrets.token_hex(32)
        login_url = f"{self.api_base_url}/auth/companion/login?token={login_token}"
        
        webbrowser.open(login_url)
        logger.info(f"Browser aberto em: {login_url}")
        
        # Faz polling por até 5 minutos (150 tentativas x 2 segundos)
        async with httpx.AsyncClient(timeout=10.0) as client:
            for i in range(150):
                try:
                    response = await client.post(
                        f"{self.api_base_url}/api/auth/companion/status",
                        json={"token": login_token}
                    )
                    
                    logger.debug(f"Poll #{i}: Status {response.status_code}, Body: {response.text}")
                    
                    if response.status_code == 200:
                        data = response.json()
                        if data.get("status") == "approved":
                            self.is_authenticated = True
                            self.token = data.get("api_token")
                            self.user_data = data.get("user")
                            self.is_admin = bool(data.get("user", {}).get("is_admin", False))
                            self.save_session()
                            logger.info(f"Login aprovado para usuário: {self.user_data.get('name')}")
                            return True, "Login realizado com sucesso!"
                        elif data.get("status") == "error":
                            logger.error(f"Erro no login: {data.get('message')}")
                            return False, data.get("message")
                except Exception as e:
                    logger.error(f"Erro no polling: {e}")
                    
                await asyncio.sleep(2)
                
        return False, "Tempo limite de login esgotado. Tente novamente."

    def logout(self):
        self.is_authenticated = False
        self.token = None
        self.user_data = None
        if os.path.exists(SESSION_FILE):
            os.remove(SESSION_FILE)
        logger.info("Logout realizado.")

    async def refresh_token(self):
        pass

    def save_session(self):
        try:
            with open(SESSION_FILE, "w") as f:
                json.dump({
                    "token": self.token,
                    "user_data": self.user_data,
                    "is_admin": self.is_admin,
                }, f)
            logger.info("Sessão salva localmente.")
        except Exception as e:
            logger.error(f"Erro ao salvar sessão: {e}")

    def load_saved_session(self):
        if not os.path.exists(SESSION_FILE):
            return False
            
        try:
            with open(SESSION_FILE, "r") as f:
                data = json.load(f)
                self.token = data.get("token")
                self.user_data = data.get("user_data")
                self.is_admin = bool(data.get("is_admin", False))
                if self.token:
                    self.is_authenticated = True
                    logger.info("Sessão carregada com sucesso.")
                    return True
        except Exception as e:
            logger.error(f"Erro ao carregar sessão: {e}")
            
        return False
