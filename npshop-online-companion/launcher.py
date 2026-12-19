import sys
from app import main

if __name__ == "__main__":
    # O launcher pode ser usado para configurar o ambiente antes de rodar o app principal
    # Exemplo: verificação de single instance, checagem de atualizações, etc.
    sys.exit(main())
