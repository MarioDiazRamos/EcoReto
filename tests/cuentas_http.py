"""Prueba los flujos de registro, acceso inicial y cambio de contraseña por HTTP."""
import http.cookiejar
import os
import re
import socket
import subprocess
import sys
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, Request, build_opener

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PHP = os.environ.get("PHP_BINARY", "php")


def token(html):
    match = re.search(r'name="csrf"\s+value="([^"]+)"', html)
    if not match:
        raise AssertionError("No se encontró el token CSRF.")
    return match.group(1)


def request(opener, base, path, values=None):
    data = urlencode(values).encode() if values is not None else None
    req = Request(base + path, data=data)
    try:
        with opener.open(req, timeout=5) as response:
            return response.status, response.read().decode(), response.geturl()
    except HTTPError as error:
        return error.code, error.read().decode(), error.geturl()


def check(condition, message):
    if not condition:
        raise AssertionError(message)
    print("OK:", message)


with tempfile.TemporaryDirectory(prefix="ecoreto-cuentas-http-") as temporal:
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]

    base = f"http://127.0.0.1:{port}"
    env = os.environ.copy()
    env["ECORETO_DB"] = os.path.join(temporal, "ecoreto.sqlite")
    env["ECORETO_SESIONES"] = os.path.join(temporal, "sesiones")
    os.mkdir(env["ECORETO_SESIONES"])
    salida = subprocess.check_output([PHP, "scripts/crear_admin.php"], cwd=ROOT, env=env, encoding="utf-8")
    coincidencia = re.search(r"Contraseña temporal: ([0-9a-f]{32})", salida)
    check(coincidencia is not None, "El script de instalación genera una contraseña temporal única")
    temporal_admin = coincidencia.group(1)
    servidor = subprocess.Popen(
        [PHP, "-d", "display_errors=0", "-S", f"127.0.0.1:{port}", "-t", "public"],
        cwd=ROOT,
        env=env,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )
    try:
        admin = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()))
        for _ in range(60):
            try:
                status, pagina, _ = request(admin, base, "/login.php")
                if status == 200:
                    break
            except (URLError, TimeoutError):
                time.sleep(0.1)
        else:
            raise AssertionError("El servidor HTTP no respondió.")

        check('href="/registro.php"' in pagina, "El acceso ofrece registro desde la aplicación")
        status, pagina, _ = request(
            admin,
            base,
            "/login.php",
            {
                "csrf": token(pagina),
                "accion": "iniciar",
                "usuario": "admin",
                "clave": temporal_admin,
            },
        )
        check(
            status == 200
            and "reemplazar la contraseña temporal" in pagina
            and 'name="accion" value="cambiar_clave"' in pagina,
            "El primer acceso admin exige cambiar la contraseña"
        )
        for ruta_admin in ("/admin_retos.php", "/moderacion.php"):
            status, bloqueada, destino = request(admin, base, ruta_admin)
            check(
                status == 200
                and destino.endswith("/login.php?cambiar=1")
                and "reemplazar la contraseña temporal" in bloqueada,
                "La administración queda bloqueada hasta actualizar la contraseña: " + ruta_admin
            )

        status, pagina, _ = request(
            admin,
            base,
            "/login.php",
            {
                "csrf": token(bloqueada),
                "accion": "cambiar_clave",
                "clave_actual": temporal_admin,
                "clave_nueva": "ecoreto-admin-seguro-2026",
                "confirmacion": "ecoreto-admin-seguro-2026",
            },
        )
        check(
            status == 200
            and "Contraseña actualizada correctamente" in pagina
            and "Administrar retos" in pagina
            and "<summary>Cambiar contraseña</summary>" in pagina,
            "El administrador puede cambiar la clave y continuar"
        )
        status, pagina, _ = request(
            admin,
            base,
            "/login.php",
            {
                "csrf": token(pagina),
                "accion": "cambiar_clave",
                "clave_actual": "ecoreto-admin-seguro-2026",
                "clave_nueva": "ecoreto-admin-seguro-2027",
                "confirmacion": "ecoreto-admin-seguro-2027",
            },
        )
        check(
            status == 200 and "Contraseña actualizada correctamente" in pagina,
            "El administrador también puede cambiar su contraseña después"
        )

        participante = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()))
        status, pagina, destino = request(participante, base, "/registro.php")
        check(status == 200 and "/registro.php" in destino, "El formulario público de registro está disponible")
        status, pagina, destino = request(
            participante,
            base,
            "/registro.php",
            {
                "csrf": token(pagina),
                "nombre_visible": "María de prueba",
                "usuario": "maria_demo",
                "clave": "participante-seguro-2026",
                "confirmacion": "participante-seguro-2026",
            },
        )
        check(
            status == 200 and "Cuenta creada correctamente" in pagina,
            "El formulario registra una persona sin comandos de terminal"
        )
        status, pagina, _ = request(
            participante,
            base,
            "/login.php",
            {
                "csrf": token(pagina),
                "accion": "iniciar",
                "usuario": "maria_demo",
                "clave": "participante-seguro-2026",
            },
        )
        check(status == 200 and "Rol" in pagina and "participante" in pagina, "La cuenta registrada inicia sesión como participante")
        status, pagina, destino = request(
            participante,
            base,
            "/admin_retos.php",
        )
        check(
            status == 403
            and destino.endswith("/admin_retos.php")
            and "Solo los moderadores" in pagina,
            "El auto-registro no concede permisos administrativos"
        )
    finally:
        servidor.terminate()
        try:
            servidor.wait(timeout=5)
        except subprocess.TimeoutExpired:
            servidor.kill()
            servidor.wait()
