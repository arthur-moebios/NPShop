import os
import pathlib

# Caminhos de configuração
APP_DIR = os.path.join(os.path.expanduser("~"), ".npshop_companion")
pathlib.Path(APP_DIR).mkdir(parents=True, exist_ok=True)
SESSION_FILE = os.path.join(APP_DIR, "session.json")

# Define se a aplicação deve usar dados mockados em vez da API real
MOCK_MODE = False

# Backend URL real (quando MOCK_MODE = False)
API_BASE_URL = "https://api.nlib.cc/api"

# Dados Mockados
MOCK_RELAY_HOST = os.environ.get("NPSHOP_RELAY_HOST", "127.0.0.1")
MOCK_RELAY_PORT = 11451
MOCK_ROOM_CODE = "TESTROOM"
MOCK_ACTION = "connect"

def get_base_url():
    if MOCK_MODE:
        return "http://mock.local"
    return API_BASE_URL
