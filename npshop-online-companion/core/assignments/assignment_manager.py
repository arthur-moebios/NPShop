import asyncio
import logging
import httpx
from core.settings.config import MOCK_MODE, MOCK_RELAY_HOST, MOCK_RELAY_PORT, MOCK_ROOM_CODE, MOCK_ACTION, API_BASE_URL

logger = logging.getLogger(__name__)

class AssignmentManager:
    def __init__(self, auth_manager=None):
        self.current_assignment = None
        self.auth_manager = auth_manager

    async def pull_assignment(self, device_id="default"):
        logger.info(f"Buscando atribuição de relay para {device_id}...")
        
        if MOCK_MODE:
            await asyncio.sleep(1)
            self.current_assignment = {
                "relay_host": MOCK_RELAY_HOST,
                "relay_port": MOCK_RELAY_PORT,
                "room_code": MOCK_ROOM_CODE,
                "action": MOCK_ACTION
            }
            logger.info("Atribuição recebida (Mock).")
            return self.current_assignment
            
        if not self.auth_manager or not self.auth_manager.token:
            logger.error("Token de autenticação ausente.")
            return None

        try:
            async with httpx.AsyncClient(timeout=15.0) as client:
                response = await client.post(
                    "https://example.com/api/consoles/ldn-relay/assignment/pull",
                    headers={"Authorization": f"Bearer {self.auth_manager.token}"},
                    json={"console_id": device_id}
                )
                
                if response.status_code == 200:
                    data = response.json()
                    self.current_assignment = data
                    logger.info(f"Atribuição recebida: {data.get('room_code')} em {data.get('relay_host')}")
                    return data
                else:
                    logger.error(f"Erro na API de atribuição: {response.status_code}")
                    return None
        except Exception as e:
            logger.error(f"Erro ao buscar atribuição: {e}")
            return None
