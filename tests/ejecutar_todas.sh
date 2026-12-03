#!/usr/bin/env bash
# Ejecuta todas las pruebas de EcoReto.
# Uso: bash tests/ejecutar_todas.sh

set -euo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$RAIZ"

echo "== Pruebas PHP =="
for prueba in \
    tests/smoke.php \
    tests/retos_estado.php \
    tests/participaciones_db.php \
    tests/participaciones_funciones.php \
    tests/participaciones_fechas.php \
    tests/participaciones_integracion.php \
    tests/cuentas.php \
    tests/retos_admin.php \
    tests/ranking.php
do
    echo "-- $prueba"
    php "$prueba"
done

echo
echo "== Pruebas HTTP con servidor propio =="
python3 tests/cuentas_http.py
python3 tests/moderacion_http.py
python3 tests/admin_retos_http.py

echo
echo "== Pruebas HTTP del catálogo =="
tmp="$(mktemp -d)"
servidor=""

limpiar() {
    estado=$?
    if [ "$estado" -ne 0 ] && [ -f "$tmp/servidor.log" ]; then
        echo "--- Registro del servidor ---"
        cat "$tmp/servidor.log"
    fi
    if [ -n "$servidor" ]; then
        kill "$servidor" 2>/dev/null || true
        wait "$servidor" 2>/dev/null || true
    fi
    rm -rf "$tmp"
    exit "$estado"
}
trap limpiar EXIT

puerto="$(python3 - <<'PY'
import socket
with socket.socket() as s:
    s.bind(("127.0.0.1", 0))
    print(s.getsockname()[1])
PY
)"

export ECORETO_DB="$tmp/ecoreto.sqlite"
export ECORETO_SESIONES="$tmp/sesiones"

php -d display_errors=0 -S "127.0.0.1:$puerto" -t public >"$tmp/servidor.log" 2>&1 &
servidor=$!

python3 - "$puerto" <<'PY'
import sys
import time
from urllib.error import URLError
from urllib.request import urlopen

url = f"http://127.0.0.1:{sys.argv[1]}/index.php"
for _ in range(80):
    try:
        with urlopen(url, timeout=2) as respuesta:
            if respuesta.status == 200:
                break
    except URLError:
        time.sleep(0.1)
else:
    raise SystemExit("El servidor PHP no respondió a tiempo.")
PY

python3 tests/http_smoke.py "http://127.0.0.1:$puerto"

echo
echo "Todas las pruebas de EcoReto pasaron."
