"""Pruebas HTTP contra php -S ya iniciado. Solo biblioteca estándar de Python."""
import sys
import re
from html.parser import HTMLParser
from urllib.parse import urlencode, urlsplit
from urllib.request import urlopen
from urllib.error import HTTPError

BASE = sys.argv[1].rstrip('/') if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
count = 0

def get(path):
    try:
        with urlopen(BASE + path, timeout=8) as r:
            return r.status, r.read().decode('utf-8')
    except HTTPError as e:
        return e.code, e.read().decode('utf-8')

def check(ok, name):
    global count
    if not ok:
        raise AssertionError(name)
    count += 1
    print('OK:', name)

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links = set()
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'a' and attrs.get('href', '').startswith('/'):
            self.links.add(attrs['href'])

status, home = get('/index.php')
check(status == 200 and home.count('<article ') == 6, 'Catálogo HTTP con seis tarjetas')
check(
    'data-estado-reto=' in home and 'Ordenar el catálogo' in home,
    'Catálogo con estado por reto y orden explícito'
)
status, water = get('/index.php?' + urlencode({'q':'agua'}))
check(status == 200 and water.count('<article ') == 1 and 'Cada gota cuenta' in water, 'GET cambia resultados por búsqueda PHP')
check('Quitar la búsqueda' in water and 'Filtros activos' in water, 'La búsqueda activa muestra un filtro removible')
status, energy = get('/index.php?' + urlencode({'q':'ENERGIA'}))
unicode_status, _ = get('/index.php?' + urlencode({'q':'á'*100}))
check(status == 200 and energy.count('<article ') == 1 and unicode_status == 200, 'Búsqueda normaliza acentos y acepta consulta UTF-8 larga')
status, waste = get('/index.php?' + urlencode({'category':'Residuos'}))
check(status == 200 and waste.count('<article ') == 2, 'Filtro HTTP por categoría')
status, empty = get('/index.php?' + urlencode({'q':'agua','category':'Residuos'}))
check(status == 200 and '<article ' not in empty and 'No encontramos retos' in empty, 'Criterios combinados muestran estado vacío')
attack = '<script>alert(1)</script>'
status, safe = get('/index.php?' + urlencode({'q':attack}))
check(status == 200 and attack not in safe and '&lt;script&gt;' in safe, 'HTML inyectado queda escapado')
for path in ['/index.php?q%5B%5D=agua', '/index.php?' + urlencode({'q':'a'*161}), '/index.php?category=Otra', '/reto.php?id=-1', '/reto.php?id%5B%5D=1', '/reto.php', '/index.php?q=%FF']:
    status, _ = get(path)
    check(status == 400, 'Entrada inválida devuelve 400: ' + path[:65])
status, by_points = get('/index.php?orden=puntos')
check(
    status == 200 and by_points.count('<article ') == 6,
    'El orden por puntos conserva el catálogo completo'
)
status, bad_order = get('/index.php?orden=desconocido')
check(
    status == 200 and bad_order.count('<article ') == 6,
    'Un orden desconocido vuelve al orden por cierre'
)
status, missing = get('/reto.php?id=999')
check(status == 404 and 'Volver al catálogo' in missing, 'Reto inexistente devuelve 404 con recuperación')
status, detail = get('/reto.php?id=1')
check(
    status == 200
    and '40' in detail
    and 'Ruta de navegación' in detail
    and ('/participar.php?id=1' in detail or 'Ver retos abiertos' in detail),
    'Detalle con ruta, estado y acción coherente con el plazo'
)
status, form = get('/participar.php?id=1')
# Comprobar que el reto 1 esté seleccionado,
# aunque el HTML contenga espacios o saltos de línea.
reto_seleccionado = re.search(
    r'<option\b[^>]*\bvalue="1"[^>]*\bselected\b',
    form,
    re.IGNORECASE | re.DOTALL
) is not None
check(
    status == 200
    and reto_seleccionado
    and 'method="post"' in form
    and 'name="csrf"' in form
    and 'name="reto_id"' in form
    and 'name="evidencia"' in form
    and 'no envía ni guarda' not in form,
    'Formulario contextual preparado para guardar evidencias'
)
# HU-02: Comprobar la página de historial sin sesión
status, pending = get('/pendiente.php')

check(
    status == 200
    and 'Mis participaciones' in pending
    and 'Inicia sesión para consultar tus participaciones' in pending
    and 'href="/login.php"' in pending
    and 'No se creó ningún registro' not in pending,
    'Historial solicita autenticación y elimina datos ficticios'
)

# HU-02: Rechazar identificadores inválidos
status, invalid_pending = get('/pendiente.php?id%5B%5D=1')

check(
    status == 400
    and 'Solicitud no disponible' in invalid_pending,
    'Historial rechaza identificadores inválidos'
)

status, ranking = get('/ranking.php')
check(
    status == 200
    and 'Ranking por persona' in ranking
    and 'Ranking por grupo' in ranking
    and 'Puntos otorgados' in ranking
    and 'Personas de ejemplo' not in ranking,
    'Ranking real por persona y grupo con estadísticas'
)
status, admin = get('/admin_retos.php')
check(
    status == 200 and 'Iniciar sesión en EcoReto' in admin,
    'Administración de retos exige sesión de moderador'
)
visited = set()
queue = ['/index.php', '/ranking.php', '/participar.php', '/pendiente.php']
while queue:
    path = queue.pop()
    if path in visited:
        continue
    visited.add(path)
    status, html = get(path)
    check(status == 200, 'Navegación interna sin enlaces rotos: ' + path)
    parser = Links()
    parser.feed(html)
    queue.extend(parser.links - visited)
status, js = get('/assets/app.js')
check(
    status == 200
    and 'aria-expanded' in js
    and 'participation-preview' not in js,
    'JavaScript conserva el menú sin redirección ficticia'
)
status, css = get('/assets/tailwind.css')
check(
    status == 200
    and 'tailwindcss' in css
    and 'name="viewport"' in home
    and 'href="/assets/tailwind.css"' in home
    and 'fonts.googleapis.com/css2?family=DM+Sans' in home
    and 'id="catalogo-retos"' in home,
    'El catálogo carga Tailwind compilado y declara las fuentes de Google'
)
for path in ['/src/retos.php', '/storage/.gitkeep']:
    status, _ = get(path)
    check(status == 404, 'Fuera de raíz pública: ' + path)
print(f'TOTAL: {count} pruebas HTTP correctas; {len(visited)} rutas internas recorridas')
print('LÍMITE: sin motor de navegador; no verifica renderizado, menú ejecutado ni contraste de color.')
