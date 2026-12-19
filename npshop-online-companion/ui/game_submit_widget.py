import logging
import qasync
from PySide6.QtWidgets import (
    QWidget, QVBoxLayout, QHBoxLayout, QLabel,
    QLineEdit, QPushButton, QTextEdit, QFrame,
)
from PySide6.QtCore import Qt
from PySide6.QtGui import QFont

from core.games.game_submit_manager import GameSubmitManager

logger = logging.getLogger(__name__)


class GameSubmitWidget(QWidget):
    """Panel for community members to contribute games via TitleID."""

    def __init__(self, auth_manager, parent=None):
        super().__init__(parent)
        self.submit_manager = GameSubmitManager(auth_manager)
        self._setup_ui()
        self._apply_styles()

    def _setup_ui(self):
        layout = QVBoxLayout(self)
        layout.setSpacing(16)
        layout.setContentsMargins(0, 0, 0, 0)

        # Title
        title = QLabel("Contribuir com Jogo")
        title.setObjectName("submitTitle")
        layout.addWidget(title)

        # Instructions
        info = QLabel(
            "Informe o TitleID do jogo (16 caracteres hexadecimais, ex: 01007EF00011E000).\n"
            "Se o jogo já existir na biblioteca, ele será pulado automaticamente.\n"
            "Caso contrário, será adicionado à fila de importação — obrigado pela contribuição!"
        )
        info.setWordWrap(True)
        info.setObjectName("submitInfo")
        layout.addWidget(info)

        # Input row
        input_row = QHBoxLayout()
        self.titleid_input = QLineEdit()
        self.titleid_input.setPlaceholderText("TitleID — ex: 01007EF00011E000")
        self.titleid_input.setMaxLength(18)  # allow 0x prefix
        self.titleid_input.returnPressed.connect(self._handle_submit)

        self.submit_btn = QPushButton("Enviar")
        self.submit_btn.setObjectName("submitBtn")
        self.submit_btn.clicked.connect(self._handle_submit)

        input_row.addWidget(self.titleid_input)
        input_row.addWidget(self.submit_btn)
        layout.addLayout(input_row)

        # Result area
        self.result_frame = QFrame()
        self.result_frame.setObjectName("resultFrame")
        self.result_frame.hide()
        result_layout = QVBoxLayout(self.result_frame)
        self.result_label = QLabel()
        self.result_label.setWordWrap(True)
        self.result_label.setObjectName("resultLabel")
        result_layout.addWidget(self.result_label)
        layout.addWidget(self.result_frame)

        # Log area
        log_title = QLabel("Histórico desta sessão")
        log_title.setObjectName("logTitle")
        layout.addWidget(log_title)

        self.log_area = QTextEdit()
        self.log_area.setReadOnly(True)
        self.log_area.setObjectName("logArea")
        layout.addWidget(self.log_area)

    def _apply_styles(self):
        self.setStyleSheet("""
            QLabel#submitTitle {
                font-size: 18px;
                font-weight: bold;
                color: #e60012;
            }
            QLabel#submitInfo {
                font-size: 13px;
                color: #555555;
            }
            QLineEdit {
                padding: 10px;
                border: 1px solid #d1d9e6;
                border-radius: 6px;
                font-size: 14px;
                font-family: monospace;
            }
            QPushButton#submitBtn {
                background-color: #e60012;
                color: white;
                padding: 10px 24px;
                border-radius: 6px;
                font-weight: bold;
                font-size: 14px;
                border: none;
                min-width: 100px;
            }
            QPushButton#submitBtn:hover { background-color: #ff1a1a; }
            QPushButton#submitBtn:disabled { background-color: #ffcccc; color: white; }
            QFrame#resultFrame {
                border-radius: 8px;
                padding: 12px;
            }
            QLabel#resultLabel { font-size: 14px; }
            QLabel#logTitle { font-size: 13px; color: #888888; margin-top: 8px; }
            QTextEdit#logArea {
                background-color: #f8f8f8;
                border: 1px solid #e0e0e0;
                border-radius: 6px;
                font-family: monospace;
                font-size: 12px;
            }
        """)

    @qasync.asyncSlot()
    async def _handle_submit(self):
        raw = self.titleid_input.text().strip()
        if not raw:
            self._show_result(False, False, "Por favor, insira um TitleID.")
            return

        self.submit_btn.setEnabled(False)
        self.submit_btn.setText("Enviando...")
        self._show_result(None, False, "Verificando...")

        result = await self.submit_manager.submit_game(raw)

        self.submit_btn.setEnabled(True)
        self.submit_btn.setText("Enviar")

        self._show_result(result['ok'], result.get('skipped', False), result['message'])
        self._append_log(result)

        if result['ok']:
            self.titleid_input.clear()

    def _show_result(self, ok, skipped, message):
        self.result_frame.show()
        self.result_label.setText(message)
        if ok is None:
            color = "#f0f0f0"
            text_color = "#555555"
        elif ok and skipped:
            color = "#fff3cd"
            text_color = "#856404"
        elif ok:
            color = "#d4edda"
            text_color = "#155724"
        else:
            color = "#f8d7da"
            text_color = "#721c24"
        self.result_frame.setStyleSheet(
            f"QFrame#resultFrame {{ background-color: {color}; border-radius: 8px; padding: 12px; }}"
            f"QLabel#resultLabel {{ color: {text_color}; font-size: 14px; }}"
        )

    def _append_log(self, result):
        from datetime import datetime
        ts = datetime.now().strftime("%H:%M:%S")
        tid = result.get('titleid', '?')
        if result.get('ok'):
            status = "PULADO" if result.get('skipped') else "ENVIADO"
        else:
            status = "ERRO"
        self.log_area.append(f"[{ts}] {tid}  →  {status}  —  {result['message']}")
