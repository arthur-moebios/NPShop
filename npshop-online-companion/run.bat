@echo off
setlocal

echo NPShop Companion - Iniciando...

if not exist ".venv\Scripts\python.exe" (
    echo Criando ambiente virtual...
    python -m venv .venv
    if errorlevel 1 (
        echo ERRO: Python nao encontrado. Instale Python 3.11+ em https://python.org
        pause
        exit /b 1
    )
)

echo Verificando dependencias...
.venv\Scripts\pip install -q -r requirements.txt

echo Iniciando aplicativo...
.venv\Scripts\python app.py

if errorlevel 1 (
    echo.
    echo O aplicativo encerrou com erro. Verifique os logs acima.
    pause
)
