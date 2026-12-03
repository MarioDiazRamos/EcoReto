"""Ejecuta la suite con la biblioteca estándar de Python y bases SQLite aisladas."""

import os
from pathlib import Path
import socket
import subprocess
import sys
import tempfile
import time
from urllib.error import URLError
from urllib.request import urlopen


RAIZ = Path(__file__).resolve().parents[1]
PHP = os.environ.get("PHP_BINARY", "php")
ENTORNO = os.environ.copy()
ENTORNO.pop("ECORETO_DB", None)
ENTORNO.pop("ECORETO_SESIONES", None)
ENTORNO["PYTHONIOENCODING"] = "utf-8"


def ejecutar(programa, archivo, *args):
    print(f"-- {archivo}", flush=True)
    subprocess.run([programa, archivo, *args], cwd=RAIZ, env=ENTORNO, check=True)


def comprobar_catalogo():
    with tempfile.TemporaryDirectory(prefix="ecoreto-catalogo-") as carpeta:
        with socket.socket() as reserva:
            reserva.bind(("127.0.0.1", 0))
            puerto = reserva.getsockname()[1]

        direccion = f"127.0.0.1:{puerto}"
        url = f"http://{direccion}"
        entorno = dict(
            ENTORNO,
            ECORETO_DB=str(Path(carpeta) / "ecoreto.sqlite"),
            ECORETO_SESIONES=str(Path(carpeta) / "sesiones"),
        )
        registro = Path(carpeta) / "php.log"
        try:
            with registro.open("wb") as log:
                servidor = subprocess.Popen(
                    [PHP, "-d", "display_errors=0", "-S", direccion, "-t", "public"],
                    cwd=RAIZ, env=entorno, stdout=log, stderr=subprocess.STDOUT,
                )
                try:
                    for _ in range(80):
                        try:
                            with urlopen(f"{url}/index.php", timeout=2) as respuesta:
                                if respuesta.status == 200:
                                    break
                        except (URLError, TimeoutError):
                            time.sleep(0.1)
                    else:
                        raise RuntimeError("El servidor PHP del catálogo no respondió.")
                    ejecutar(sys.executable, "tests/http_smoke.py", url)
                finally:
                    servidor.terminate()
                    try:
                        servidor.wait(timeout=5)
                    except subprocess.TimeoutExpired:
                        servidor.kill()
                        servidor.wait()
        except (subprocess.CalledProcessError, RuntimeError):
            print(registro.read_text(encoding="utf-8", errors="replace"), file=sys.stderr)
            raise


def main():
    print("== Pruebas PHP ==", flush=True)
    for nombre in (
        "smoke.php", "retos_estado.php", "participaciones_db.php",
        "participaciones_funciones.php", "participaciones_fechas.php",
        "participaciones_integracion.php", "cuentas.php", "retos_admin.php", "ranking.php",
    ):
        ejecutar(PHP, f"tests/{nombre}")

    print("\n== Pruebas HTTP ==", flush=True)
    for nombre in ("cuentas_http.py", "moderacion_http.py", "admin_retos_http.py"):
        ejecutar(sys.executable, f"tests/{nombre}")
    comprobar_catalogo()
    print("\nTodas las pruebas de EcoReto pasaron.")


if __name__ == "__main__":
    try:
        main()
    except subprocess.CalledProcessError as error:
        raise SystemExit(error.returncode) from error
