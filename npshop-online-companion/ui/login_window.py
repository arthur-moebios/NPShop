from PySide6.QtWidgets import (QMainWindow, QWidget, QVBoxLayout, QHBoxLayout, 
                                 QLabel, QLineEdit, QPushButton, QCheckBox, QMessageBox)
from PySide6.QtCore import Qt
import qasync

from core.auth.auth_manager import AuthManager
from ui.main_window import MainWindow
import logging

logger = logging.getLogger(__name__)

class LoginWindow(QMainWindow):
    def __init__(self):
        super().__init__()
        self.setWindowTitle("NPShop Online Companion - Login")
        self.setFixedSize(400, 500)
        self.auth_manager = AuthManager()
        self.setup_ui()
        self.apply_styles()

    def setup_ui(self):
        central_widget = QWidget()
        self.setCentralWidget(central_widget)
        
        layout = QVBoxLayout()
        layout.setAlignment(Qt.AlignCenter)
        layout.setSpacing(20)
        layout.setContentsMargins(40, 40, 40, 40)

        # Title
        title = QLabel("NPShop Companion")
        title.setObjectName("titleLabel")
        title.setAlignment(Qt.AlignCenter)
        layout.addWidget(title)

        # Subtitle
        subtitle = QLabel("Conecte-se para jogar na rede LDN")
        subtitle.setObjectName("subtitleLabel")
        subtitle.setAlignment(Qt.AlignCenter)
        layout.addWidget(subtitle)

        # Instructions
        instructions = QLabel("Clique no botão abaixo para abrir seu navegador e autenticar com sua conta da NPShop.")
        instructions.setWordWrap(True)
        instructions.setAlignment(Qt.AlignCenter)
        instructions.setStyleSheet("color: #a0a0a0; font-size: 14px;")
        layout.addWidget(instructions)

        # Login Button
        self.login_btn = QPushButton("Fazer Login via Navegador")
        self.login_btn.clicked.connect(self.handle_login)
        layout.addWidget(self.login_btn)

        central_widget.setLayout(layout)

    def apply_styles(self):
        self.setStyleSheet("""
            QMainWindow {
                background-color: #ffffff;
            }
            QLabel {
                color: #333333;
            }
            QLabel#titleLabel {
                font-size: 24px;
                font-weight: bold;
                color: #e60012;
            }
            QLabel#subtitleLabel {
                font-size: 14px;
                color: #666666;
                margin-bottom: 20px;
            }
            QPushButton {
                background-color: #e60012;
                color: #ffffff;
                padding: 12px;
                border-radius: 6px;
                font-weight: bold;
                font-size: 14px;
                border: none;
            }
            QPushButton:hover {
                background-color: #ff1a1a;
            }
            QPushButton:pressed {
                background-color: #cc0000;
            }
        """)

    @qasync.asyncSlot()
    async def handle_login(self):
        self.login_btn.setEnabled(False)
        self.login_btn.setText("Aguardando autorização...")

        success, message = await self.auth_manager.login()

        if success:
            self.main_window = MainWindow(self.auth_manager)
            self.main_window.show()
            self.close()
        else:
            QMessageBox.critical(self, "Falha no Login", message)
            self.login_btn.setEnabled(True)
            self.login_btn.setText("Fazer Login via Navegador")
