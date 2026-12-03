# EcoReto

Proyecto 05 de Aplicaciones de Internet 2026. Las campañas ecológicas suelen registrar manualmente la participación y ofrecen poca información sobre el avance. EcoReto permite consultar retos con fechas y puntos, registrar evidencias, validarlas, asignar puntos tras la aprobación y visualizar resultados reales por persona y grupo.

## Funcionalidades

- Catálogo de retos con búsqueda, filtros removibles, orden por cierre, puntos o fecha de alta, y detalle según vigencia.
- Registro de participantes, inicio de sesión y configuración inicial del administrador con cambio de contraseña obligatorio.
- Registro persistente de participaciones con evidencia de 10 a 1000 caracteres, prevención de duplicados y validación de fechas en la zona `America/Mexico_City`.
- Historial privado de participaciones y consulta de puntos y motivos de revisión.
- Moderación de evidencias con aprobación o rechazo, protección CSRF y prohibición de validar la evidencia propia.
- Asignación transaccional de puntos: sólo la aprobación otorga puntos y una participación nunca recibe dos asientos.
- Administración completa de retos: alta, edición, activación, desactivación y eliminación protegida cuando existe historial.
- Ranking real por persona y por grupo, con empates, y estadísticas de participaciones y puntos.
- Inicialización automática de SQLite, retos de demostración y migraciones idempotentes.

Quedan fuera del alcance las recompensas monetarias y la verificación automática de residuos mediante fotografías.

## Tecnologías

HTML5, Tailwind CSS 4 compilado, DM Sans y Fraunces de Google Fonts, JavaScript nativo y PHP 8.x con SQLite mediante PDO. No requiere Composer ni dependencias de PHP.

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_sqlite` y `sqlite3`.
- Python 3 para ejecutar la suite completa, incluidas las pruebas HTTP.
- Navegador moderno. Tailwind se sirve desde `public/assets/tailwind.css`. Para cargar las fuentes de Google se necesita internet, con fuentes de respaldo cuando no hay conexión.

Para regenerar Tailwind después de cambiar las vistas, ejecutar `npm ci` y `npm run build:css` con Node.js 20 o superior. El CSS compilado viene incluido en el repositorio.

## Ejecución local

1. Abre EcoReto en la rama `feature/final` o clónala con `git clone --branch feature/final https://github.com/MarioDiazRamos/EcoReto.git`. Una vez publicado el release, en un equipo nuevo clona el repositorio y selecciona la etiqueta estable.

```sh
git clone https://github.com/MarioDiazRamos/EcoReto.git
cd EcoReto
git switch --detach v1.0.0
```

2. Verifica `php -v` y `php -m`. Inicia el servidor desde esa carpeta.

```sh
php -S 127.0.0.1:8000 -t public
```

3. Abre `http://127.0.0.1:8000/index.php`. La primera petición crea `storage/ecoreto.sqlite`, aplica las migraciones e inserta los seis retos de demostración. Detén el servidor con `Ctrl+C`.

No hay variables obligatorias. Puedes establecer `ECORETO_DB` para usar otra base SQLite y `ECORETO_SESIONES` para usar otra carpeta de sesiones. El esquema completo está en [database/schema.sql](database/schema.sql) y las semillas en [src/retos.php](src/retos.php).

### Participantes y administrador inicial

- Para registrarte como participante, usa [la pantalla de registro](http://127.0.0.1:8000/registro.php) o el enlace en `/login.php`.
- Para configurar un administrador, ejecuta `php scripts/crear_admin.php` en la terminal. El comando crea `admin` e imprime una contraseña temporal aleatoria una sola vez. Inicia sesión y reemplázala antes de abrir moderación o administración. La contraseña nueva debe tener al menos 12 caracteres y hasta 72 bytes. Volver a ejecutar el comando conserva la cuenta y su contraseña.

### Cuentas de demostración

```sh
php scripts/crear_usuarios_demo.php
```

El comando crea `rodo_demo` (participante) y `mod_demo` (moderador), imprime sus claves y los asigna a dos grupos de ejemplo para el ranking por grupo. Si las cuentas ya existen, conserva sus claves y sólo completa el grupo cuando falta.

Las claves no se pueden recuperar desde la base de datos porque se almacenan como hashes. Si se perdieron, genera claves nuevas para ambas cuentas demo con:

```sh
php scripts/crear_usuarios_demo.php --restablecer-claves
```

El comando imprime las nuevas claves; las claves anteriores dejan de funcionar.

Flujo de demostración:

1. Iniciar sesión como `rodo_demo` y registrar una participación en un reto abierto.
2. Cerrar sesión e iniciar como `mod_demo`.
3. Revisar la evidencia en `/moderacion.php` y aprobarla.
4. Consultar `/pendiente.php` para ver el estado y los puntos.
5. Abrir `/ranking.php` para comprobar el ranking real por persona y grupo.
6. Abrir `/admin_retos.php` para crear, editar, desactivar o eliminar retos.

### Usar una base de demostración aislada

La base y las sesiones quedan fuera de la raíz pública y de Git. Para empezar con una base aparte, configura `ECORETO_DB` con una ruta nueva en la terminal donde ejecutes los scripts y el servidor.

```powershell
$env:ECORETO_DB = "$PWD/storage/ecoreto-demo.sqlite"
php scripts/crear_usuarios_demo.php
php -S 127.0.0.1:8000 -t public
```

En macOS o Linux, usa `export ECORETO_DB="$PWD/storage/ecoreto-demo.sqlite"` antes de los mismos comandos PHP.

## Pruebas

La suite ejecuta nueve archivos PHP y cuatro scripts HTTP con bases en memoria o temporales.

```sh
python tests/ejecutar_todas.py
```

Usa `python3` si así se invoca Python 3 en tu equipo. `bash tests/ejecutar_todas.sh` sigue disponible. Consulta la [matriz por caso y la evidencia](docs/ENTREGA-FINAL.md#5-evidencia-de-pruebas).

## Estructura

```text
public/       Páginas y recursos servidos por PHP
styles/       Tema y entrada de compilación de Tailwind
src/          Catálogo, cuentas, participaciones, moderación, retos y ranking
database/     Migraciones SQL idempotentes y esquema completo
scripts/      Configuración inicial y cuentas de demostración
storage/      Base SQLite y sesiones locales (excluidas de Git)
tests/        Pruebas PHP y HTTP
docs/         Backlog, modelo de datos y documentos de entrega
```

## Documentación

- [Backlog y calendario](docs/BACKLOG.md)
- [Modelo de datos y reglas de puntuación](docs/MODELO.md)
- [Entrega final, pruebas y demostración](docs/ENTREGA-FINAL.md)
- [HU-02: participaciones](docs/HU-02.md)
- [HU-04: administración de retos](docs/HU-04.md)
- [HU-05: ranking y estadísticas](docs/HU-05.md)
- [Integrantes y responsabilidades](docs/EQUIPO.md)
- [Primera entrega](docs/ENTREGA-01.md)
- [Reconstrucción de la segunda revisión](docs/ENTREGA-02.md)
- [Historias de usuario](https://github.com/MarioDiazRamos/EcoReto/issues)
