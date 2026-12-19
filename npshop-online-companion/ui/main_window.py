import logging
import qasync
from PySide6.QtWidgets import (
    QMainWindow, QWidget, QVBoxLayout, QHBoxLayout,
    QLabel, QPushButton, QFrame, QGridLayout,
    QMessageBox, QTabWidget,
)
from PySide6.QtCore import Qt

from core.assignments.assignment_manager import AssignmentManager
from core.relay.relay_process import RelayProcess
from core.games.game_submit_manager import GameSubmitManager
from core.settings.config import MOCK_MODE
from ui.game_submit_widget import GameSubmitWidget

logger = logging.getLogger(__name__)


class MainWindow(QMainWindow):
    def __init__(self, auth_manager):
        super().__init__()
        self.auth_manager = auth_manager
        self.assignment_manager = AssignmentManager(self.auth_manager)
        self.relay_process = RelayProcess()
        self.game_submit_manager = GameSubmitManager(self.auth_manager)

        self.setWindowTitle("NPShop Companion")
        self.setFixedSize(860, 620)

        self._setup_ui()
        self._apply_styles()
        self._update_status("Tudo pronto", "#00d2ff")

        # Refresh user permissions from server in background
        self._refresh_permissions_async()

    # ------------------------------------------------------------------
    # UI setup
    # ------------------------------------------------------------------

    def _setup_ui(self):
        central = QWidget()
        self.setCentralWidget(central)

        root = QVBoxLayout(central)
        root.setSpacing(16)
        root.setContentsMargins(24, 24, 24, 24)

        # Header
        header = QHBoxLayout()
        name = self.auth_manager.user_data.get('name', 'Jogador') if self.auth_manager.user_data else 'Jogador'
        welcome = QLabel(f"Bem-vindo, {name}")
        welcome.setObjectName("welcomeLabel")
        self.status_label = QLabel("Tudo pronto")
        self.status_label.setObjectName("statusLabel")
        self.status_label.setAlignment(Qt.AlignRight | Qt.AlignVCenter)

        logout_btn = QPushButton("Sair")
        logout_btn.setObjectName("logoutBtn")
        logout_btn.clicked.connect(self._handle_logout)

        header.addWidget(welcome)
        header.addStretch()
        header.addWidget(self.status_label)
        header.addWidget(logout_btn)
        root.addLayout(header)

        # Tab widget — tabs depend on permission
        self.tabs = QTabWidget()
        self.tabs.setObjectName("mainTabs")

        # Tab: Contribuir Jogos — available to everyone
        self.submit_tab = GameSubmitWidget(self.auth_manager)
        self.tabs.addTab(self.submit_tab, "Contribuir Jogos")

        # Tab: Relay Online — available to everyone (LDN play)
        relay_widget = self._build_relay_tab()
        self.tabs.addTab(relay_widget, "Relay Online")

        # Tab: Admin — only shown to admins (added after permission refresh)
        # Placeholder inserted now; replaced after fetch
        self.admin_tab_widget = None

        root.addWidget(self.tabs)

    def _build_relay_tab(self) -> QWidget:
        w = QWidget()
        layout = QVBoxLayout(w)
        layout.setSpacing(16)
        layout.setContentsMargins(0, 8, 0, 0)

        info_frame = QFrame()
        info_frame.setObjectName("contentFrame")
        grid = QGridLayout(info_frame)

        self.room_label = QLabel("Sala Atual: Nenhuma")
        self.players_label = QLabel("Players Online: 0")
        self.relay_label = QLabel("Relay: Desconectado")
        self.dependency_label = QLabel("Dependências: Verificando...")

        grid.addWidget(self.room_label, 0, 0)
        grid.addWidget(self.players_label, 0, 1)
        grid.addWidget(self.relay_label, 1, 0)
        grid.addWidget(self.dependency_label, 1, 1)

        layout.addWidget(info_frame)

        btn_row = QHBoxLayout()
        self.connect_btn = QPushButton("Conectar ao Relay")
        self.connect_btn.setObjectName("primaryBtn")
        self.connect_btn.clicked.connect(self._connect_relay)

        self.disconnect_btn = QPushButton("Desconectar")
        self.disconnect_btn.clicked.connect(self._disconnect_relay)
        self.disconnect_btn.setEnabled(False)

        btn_row.addWidget(self.connect_btn)
        btn_row.addWidget(self.disconnect_btn)
        btn_row.addStretch()
        layout.addLayout(btn_row)
        layout.addStretch()

        return w

    def _build_admin_tab(self) -> QWidget:
        w = QWidget()
        layout = QVBoxLayout(w)
        layout.setContentsMargins(0, 8, 0, 0)
        layout.setSpacing(12)

        title = QLabel("Painel Administrativo")
        title.setObjectName("adminTitle")
        layout.addWidget(title)

        note = QLabel(
            "Você tem acesso de administrador.\n"
            "Use o painel web para operações avançadas de importação e gerenciamento do catálogo."
        )
        note.setWordWrap(True)
        note.setObjectName("adminNote")
        layout.addWidget(note)

        open_admin_btn = QPushButton("Abrir Painel Admin no Navegador")
        open_admin_btn.setObjectName("primaryBtn")
        open_admin_btn.clicked.connect(self._open_admin_panel)
        layout.addWidget(open_admin_btn)
        layout.addStretch()

        return w

    # ------------------------------------------------------------------
    # Styles
    # ------------------------------------------------------------------

    def _apply_styles(self):
        self.setStyleSheet("""
            QMainWindow { background-color: #f6f8fc; }
            QLabel { color: #333333; font-size: 14px; }
            QLabel#welcomeLabel { font-size: 18px; font-weight: bold; color: #e60012; }
            QLabel#statusLabel { font-weight: bold; font-size: 13px; }
            QLabel#adminTitle { font-size: 18px; font-weight: bold; color: #333333; }
            QLabel#adminNote { font-size: 13px; color: #555555; }
            QFrame#contentFrame {
                background-color: #ffffff;
                border-radius: 10px;
                padding: 16px;
                border: 1px solid #d1d9e6;
            }
            QTabWidget#mainTabs::pane {
                border: 1px solid #d1d9e6;
                border-radius: 8px;
                background-color: #ffffff;
                padding: 16px;
            }
            QTabBar::tab {
                padding: 8px 20px;
                font-size: 13px;
                color: #555555;
                border: 1px solid transparent;
                border-bottom: none;
                border-radius: 6px 6px 0 0;
                margin-right: 2px;
            }
            QTabBar::tab:selected {
                background-color: #ffffff;
                color: #e60012;
                font-weight: bold;
                border-color: #d1d9e6;
            }
            QPushButton {
                background-color: #ffffff;
                color: #333333;
                padding: 10px 18px;
                border-radius: 6px;
                font-weight: bold;
                border: 1px solid #d1d9e6;
            }
            QPushButton:hover { background-color: #f0f0f0; }
            QPushButton:disabled { background-color: #f0f0f0; color: #bbbbbb; }
            QPushButton#primaryBtn {
                background-color: #e60012;
                color: white;
                border: none;
            }
            QPushButton#primaryBtn:hover { background-color: #ff1a1a; }
            QPushButton#primaryBtn:disabled { background-color: #ffcccc; color: white; }
            QPushButton#logoutBtn {
                background-color: transparent;
                color: #888888;
                border: 1px solid #d1d9e6;
                padding: 6px 14px;
                font-size: 12px;
            }
            QPushButton#logoutBtn:hover { background-color: #f5f5f5; }
        """)

    # ------------------------------------------------------------------
    # Slots
    # ------------------------------------------------------------------

    def _update_status(self, text, color):
        self.status_label.setText(text)
        self.status_label.setStyleSheet(f"color: {color}; font-weight: bold; font-size: 13px;")

    def _handle_logout(self):
        self.auth_manager.logout()
        from ui.login_window import LoginWindow
        self.login_window = LoginWindow()
        self.login_window.show()
        self.close()

    def _open_admin_panel(self):
        import webbrowser
        webbrowser.open(f"{self.auth_manager.api_base_url.replace('/api', '')}/admin")

    @qasync.asyncSlot()
    async def _connect_relay(self):
        self.connect_btn.setEnabled(False)
        self._update_status("Aguardando sala...", "#ffaa00")

        assignment = await self.assignment_manager.pull_assignment()

        if not assignment:
            self._update_status("Falha ao obter sala", "#ff3333")
            self.connect_btn.setEnabled(True)
            QMessageBox.critical(self, "Erro", "Não foi possível obter uma sala do servidor.")
            return

        self.room_label.setText(f"Sala Atual: {assignment['room_code']}")
        self.relay_label.setText(f"Relay: {assignment['relay_host']}:{assignment['relay_port']}")
        self._update_status("Entrando no relay...", "#ffaa00")

        await self.relay_process.start(assignment['relay_host'], assignment['relay_port'])

        self._update_status("Conectado", "#00cc44")
        self.disconnect_btn.setEnabled(True)

    @qasync.asyncSlot()
    async def _disconnect_relay(self):
        self.disconnect_btn.setEnabled(False)
        self._update_status("Desconectando...", "#ffaa00")

        await self.relay_process.stop()

        self.room_label.setText("Sala Atual: Nenhuma")
        self.relay_label.setText("Relay: Desconectado")
        self._update_status("Desconectado", "#a0a0a0")
        self.connect_btn.setEnabled(True)

    # ------------------------------------------------------------------
    # Permission refresh
    # ------------------------------------------------------------------

    def _refresh_permissions_async(self):
        import asyncio
        asyncio.ensure_future(self._do_refresh_permissions())

    async def _do_refresh_permissions(self):
        me = await self.game_submit_manager.fetch_me()
        if not me:
            return

        # Update auth_manager with fresh data
        self.auth_manager.is_admin = bool(me.get('is_admin', False))
        if self.auth_manager.user_data:
            self.auth_manager.user_data.update({k: me[k] for k in ('name', 'email', 'plan') if k in me})
        self.auth_manager.save_session()

        # Show admin tab if needed
        if self.auth_manager.is_admin and self.admin_tab_widget is None:
            self.admin_tab_widget = self._build_admin_tab()
            self.tabs.addTab(self.admin_tab_widget, "Admin")
            logger.info("Admin tab added for super admin user.")
