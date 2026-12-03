#!/usr/bin/env bash
# Punto de entrada compatible con la suite anterior.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

if python3 -c 'import sys; sys.exit(sys.version_info.major != 3)' >/dev/null 2>&1; then
    exec python3 tests/ejecutar_todas.py
fi
exec python tests/ejecutar_todas.py
