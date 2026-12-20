import logging
import re
import httpx
from core.settings.config import MOCK_MODE

logger = logging.getLogger(__name__)

TITLEID_RE = re.compile(r'^[A-Fa-f0-9]{16}$')


def normalize_titleid(raw: str) -> str:
    """Return upper-cased 16-char hex TitleID or empty string if invalid."""
    cleaned = raw.strip().upper()
    # Accept with or without 0x prefix
    if cleaned.startswith('0X'):
        cleaned = cleaned[2:]
    return cleaned if TITLEID_RE.match(cleaned) else ''


class GameSubmitManager:
    def __init__(self, auth_manager):
        self.auth_manager = auth_manager
        self.api_base_url = auth_manager.api_base_url

    async def submit_game(self, titleid_raw: str) -> dict:
        """
        Submit a game TitleID to the community pipeline.

        Returns a dict with keys:
          ok (bool), skipped (bool), message (str), titleid (str)
        """
        titleid = normalize_titleid(titleid_raw)
        if not titleid:
            return {'ok': False, 'skipped': False, 'message': 'TitleID inválido. Use 16 caracteres hexadecimais.', 'titleid': ''}

        if MOCK_MODE:
            logger.info(f"[MOCK] submit_game: {titleid}")
            import asyncio
            await asyncio.sleep(0.5)
            if titleid == 'AAAAAAAAAAAAAAAA':
                return {'ok': True, 'skipped': True, 'message': 'Jogo já existe na biblioteca. Nenhuma ação necessária.', 'titleid': titleid}
            return {'ok': True, 'skipped': False, 'message': 'Jogo enfileirado para importação. Obrigado pela contribuição!', 'titleid': titleid}

        headers = {'Authorization': f'Bearer {self.auth_manager.token}', 'Accept': 'application/json'}
        try:
            async with httpx.AsyncClient(timeout=15.0) as client:
                resp = await client.post(
                    f'{self.api_base_url}/community/games/submit',
                    json={'titleid': titleid},
                    headers=headers,
                )
                data = resp.json()
                if resp.status_code == 200 and data.get('ok'):
                    if data.get('skipped'):
                        msg = 'Jogo já existe na biblioteca. Nenhuma ação necessária.'
                    else:
                        msg = data.get('message', 'Jogo enfileirado com sucesso!')
                    return {'ok': True, 'skipped': data.get('skipped', False), 'message': msg, 'titleid': titleid}
                # Validation error (422)
                if resp.status_code == 422:
                    errors = data.get('errors', {})
                    msg = next(iter(errors.values()), ['TitleID inválido.'])[0]
                    return {'ok': False, 'skipped': False, 'message': msg, 'titleid': titleid}
                return {'ok': False, 'skipped': False, 'message': data.get('message', f'Erro do servidor ({resp.status_code}).'), 'titleid': titleid}
        except Exception as e:
            logger.error(f"submit_game error: {e}")
            return {'ok': False, 'skipped': False, 'message': f'Erro de conexão: {e}', 'titleid': titleid}

    async def fetch_me(self) -> dict | None:
        """Fetch current user info + permissions from the server."""
        if MOCK_MODE:
            return {'id': 1, 'name': 'Jogador Mock', 'email': 'mock@example.com', 'is_admin': False, 'plan': None}

        headers = {'Authorization': f'Bearer {self.auth_manager.token}', 'Accept': 'application/json'}
        try:
            async with httpx.AsyncClient(timeout=10.0) as client:
                resp = await client.get(f'{self.api_base_url}/auth/me', headers=headers)
                if resp.status_code == 200:
                    return resp.json()
        except Exception as e:
            logger.error(f"fetch_me error: {e}")
        return None
