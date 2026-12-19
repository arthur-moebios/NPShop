import sys
import asyncio
from PySide6.QtWidgets import QApplication
from PySide6.QtGui import QIcon
import qasync

from ui.login_window import LoginWindow
from ui.main_window import MainWindow
from core.settings.config import MOCK_MODE
import logging
import os

logger = logging.getLogger(__name__)

def resource_path(relative_path):
    """ Get absolute path to resource, works for dev and for PyInstaller """
    try:
        # PyInstaller creates a temp folder and stores path in _MEIPASS
        base_path = sys._MEIPASS
    except Exception:
        base_path = os.path.abspath(".")

    return os.path.join(base_path, relative_path)

def setup_logging():
    log_dir = os.path.join(os.path.expanduser("~"), ".npshop_companion", "logs")
    if not os.path.exists(log_dir):
        os.makedirs(log_dir)
    
    log_file = os.path.join(log_dir, "app.log")
    logging.basicConfig(
        level=logging.INFO,
        format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
        handlers=[
            logging.FileHandler(log_file, encoding='utf-8'),
            logging.StreamHandler()
        ]
    )
    logger.info(f"Log iniciado em: {log_file}")

def main():
    setup_logging()
    app = QApplication(sys.argv)
    # Configura o ícone da aplicação
    icon_path = resource_path("icon.png")
    if os.path.exists(icon_path):
        app.setWindowIcon(QIcon(icon_path))
    
    # Use qasync to integrate asyncio with PySide6 event loop
    loop = qasync.QEventLoop(app)
    asyncio.set_event_loop(loop)
    
    login_window = LoginWindow()
    
    # Se já estiver autenticado, vai direto para a MainWindow
    if login_window.auth_manager.is_authenticated:
        main_window = MainWindow(login_window.auth_manager)
        main_window.show()
    else:
        login_window.show()
    
    with loop:
        loop.run_forever()

if __name__ == "__main__":
    main()
