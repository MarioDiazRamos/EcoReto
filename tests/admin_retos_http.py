"""Prueba HTTP de la HU-04: CRUD de retos con sesión y CSRF.

Levanta un servidor PHP con una copia temporal del proyecto para no
modificar la base de datos local.
"""
import re
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
from contextlib import closing
from datetime import date, timedelta
from http.cookiejar import CookieJar
from pathlib import Path
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import HTTPCookieProcessor, build_opener

ROOT = Path(__file__).resolve().parents[1]


class Sesion:
    def __init__(self, base):
        self.base = base
        self.cliente = build_opener(HTTPCookieProcessor(CookieJar()))

    def pagina(self, ruta, datos=None, esperado=200):
        cuerpo = urlencode(datos).encode() if datos is not None else None
        try:
            respuesta = self.cliente.open(self.base + ruta, cuerpo, timeout=5)
        except HTTPError as error:
            respuesta = error
        with respuesta:
            pagina = respuesta.read().decode()
            assert respuesta.status == esperado, (ruta, respuesta.status, esperado)
            return pagina

    def token(self, ruta="/admin_retos.php"):
        return re.search(r'name="csrf"\s+value="([^"]+)"', self.pagina(ruta))[1]

    def enviar(self, ruta, datos, esperado=200, con_token=True):
        cuerpo = dict(datos)
        if con_token:
            cuerpo["csrf"] = self.token(ruta)
        return self.pagina(ruta, cuerpo, esperado)


def datos_reto(titulo, **cambios):
    hoy = date.today()
    datos = {
        "accion": "crear",
        "titulo": titulo,
        "categoria": "Comunidad",
        "puntos": "35",
        "inicio": (hoy - timedelta(days=1)).isoformat(),
        "fin": (hoy + timedelta(days=5)).isoformat(),
        "descripcion": "Reto creado desde la prueba automática de administración.",
        "evidencia": "Describe la acción realizada durante el reto.",
    }
    datos.update(cambios)
    return datos


def probar(base, raiz):
    anonimo = Sesion(base)
    anonimo.pagina("/index.php")

    cuentas = subprocess.check_output(
        ["php", "scripts/crear_usuarios_demo.php"], cwd=raiz
    ).decode()
    claves = {
        usuario: re.search(rf"{usuario} .*Clave: (\w+)", cuentas)[1]
        for usuario in ("rodo_demo", "mod_demo")
    }

    autor, moderador = Sesion(base), Sesion(base)
    assert "Sesión iniciada" in autor.enviar(
        "/login.php", {"usuario": "rodo_demo", "clave": claves["rodo_demo"]}
    )
    assert "Sesión iniciada" in moderador.enviar(
        "/login.php", {"usuario": "mod_demo", "clave": claves["mod_demo"]}
    )

    # Autorización: una persona sin rol de moderador no administra retos.
    autor.pagina("/admin_retos.php", esperado=403)

    panel = moderador.pagina("/admin_retos.php")
    assert "Administración de retos" in panel and "Crear reto" in panel

    # CSRF obligatorio.
    moderador.pagina("/admin_retos.php", datos_reto("Sin token"), esperado=403)

    # Validación en servidor: cierre anterior al inicio.
    moderador.enviar(
        "/admin_retos.php",
        datos_reto(
            "Fechas inválidas",
            inicio=(date.today() + timedelta(days=5)).isoformat(),
            fin=(date.today() + timedelta(days=1)).isoformat(),
        ),
        esperado=422,
    )

    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        assert db.execute(
            "SELECT COUNT(*) FROM retos WHERE titulo = 'Fechas inválidas'"
        ).fetchone() == (0,)

    # Alta.
    creado = moderador.enviar(
        "/admin_retos.php", datos_reto("Reto administrado")
    )
    assert "Reto creado y publicado" in creado

    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        fila = db.execute(
            "SELECT id, puntos, activo FROM retos WHERE titulo = 'Reto administrado'"
        ).fetchone()
        assert fila is not None
        reto_id, puntos, activo = fila
        assert puntos == 35 and activo == 1

    assert "Reto administrado" in moderador.pagina("/index.php")

    # Edición.
    actualizado = moderador.enviar(
        "/admin_retos.php",
        datos_reto(
            "Reto administrado v2",
            accion="actualizar",
            reto_id=reto_id,
            puntos="50",
            categoria="Agua",
        ),
    )
    assert "Reto actualizado correctamente" in actualizado

    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        assert db.execute(
            "SELECT titulo, puntos, categoria FROM retos WHERE id = ?", (reto_id,)
        ).fetchone() == ("Reto administrado v2", 50, "Agua")

    # Desactivar oculta el reto del catálogo público sin borrarlo.
    moderador.enviar(
        "/admin_retos.php",
        {"accion": "desactivar", "reto_id": reto_id},
    )
    assert "Reto administrado v2" not in moderador.pagina("/index.php")
    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        assert db.execute(
            "SELECT activo FROM retos WHERE id = ?", (reto_id,)
        ).fetchone() == (0,)

    # Reactivar.
    moderador.enviar(
        "/admin_retos.php",
        {"accion": "activar", "reto_id": reto_id},
    )
    assert "Reto administrado v2" in moderador.pagina("/index.php")

    # Participación real para comprobar la protección del historial.
    autor.enviar(
        "/participar.php",
        {
            "reto_id": reto_id,
            "evidencia": "Evidencia de prueba para proteger el historial del reto.",
        },
    )

    conflicto = moderador.enviar(
        "/admin_retos.php",
        {"accion": "eliminar", "reto_id": reto_id},
        esperado=409,
    )
    assert "Desactívalo para conservar el historial" in conflicto
    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        assert db.execute(
            "SELECT COUNT(*) FROM retos WHERE id = ?", (reto_id,)
        ).fetchone() == (1,)

    # Un reto sin participaciones sí se puede eliminar.
    moderador.enviar(
        "/admin_retos.php", datos_reto("Reto desechable")
    )
    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        desechable = db.execute(
            "SELECT id FROM retos WHERE titulo = 'Reto desechable'"
        ).fetchone()[0]

    eliminado = moderador.enviar(
        "/admin_retos.php",
        {"accion": "eliminar", "reto_id": desechable},
    )
    assert "Reto eliminado definitivamente" in eliminado
    with closing(sqlite3.connect(raiz / "storage/ecoreto.sqlite")) as db:
        assert db.execute(
            "SELECT COUNT(*) FROM retos WHERE id = ?", (desechable,)
        ).fetchone() == (0,)

    # El panel refleja la participación pendiente del reto conservado.
    panel_final = moderador.pagina("/admin_retos.php")
    assert "Reto administrado v2" in panel_final
    assert re.search(r"1 participación\(es\)", panel_final)


if __name__ == "__main__":
    with tempfile.TemporaryDirectory() as carpeta:
        raiz = Path(carpeta)
        for nombre in ["public", "src", "database", "scripts"]:
            shutil.copytree(ROOT / nombre, raiz / nombre)
        (raiz / "storage").mkdir()
        with socket.socket() as puerto:
            puerto.bind(("127.0.0.1", 0))
            direccion = f"127.0.0.1:{puerto.getsockname()[1]}"
        base = "http://" + direccion
        servidor = subprocess.Popen(
            ["php", "-d", "display_errors=0", "-d",
             f'session.save_path="{raiz.as_posix()}"', "-S", direccion, "-t", "public"],
            cwd=raiz, stderr=subprocess.DEVNULL,
        )
        try:
            for intento in range(50):
                try:
                    Sesion(base).pagina("/login.php")
                    break
                except URLError:
                    if servidor.poll() is not None or intento == 49:
                        raise
                    time.sleep(0.1)
            probar(base, raiz)
        finally:
            servidor.terminate()
            servidor.wait()
    print("OK: autorización, CSRF, alta, edición, activación, borrado protegido y catálogo.")
