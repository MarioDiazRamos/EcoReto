# EcoReto

Proyecto 05 de Aplicaciones de Internet 2026. Las campañas ecológicas suelen registrar manualmente la participación y ofrecen poca información sobre el avance. EcoReto permite consultar retos con fechas y puntos, registrar evidencias, validarlas, asignar puntos tras la aprobación y visualizar resultados reales por persona y grupo.

## Funcionalidades

- Catálogo de retos con búsqueda por texto, filtro por categoría, estado visible (abierto, próximamente o cerrado), orden por cierre, puntos o fecha y un reto destacado.
- Detalle con ruta de navegación y acción principal coherente con el plazo: registrar cuando está abierto, ver otros retos cuando no lo está.
- Registro desde la aplicación con nombre visible, usuario y contraseña; inicio de sesión y cambio de contraseña con `password_hash()` / `password_verify()`.
- Cuenta local inicial `admin` con cambio obligatorio de contraseña antes de entrar a moderación o administración.
- Registro persistente de participaciones con evidencia de 10 a 1000 caracteres, prevención de duplicados y validación de fechas en la zona `America/Mexico_City`.
- Historial privado de participaciones y consulta de puntos y motivos de revisión.
- Navegación con migas de pan, filtros activos removibles y menú móvil que anuncia su estado y se cierra con `Esc`.
- Moderación de evidencias con aprobación o rechazo, protección CSRF y prohibición de validar la evidencia propia.
- Asignación transaccional de puntos: sólo la aprobación otorga puntos y una participación nunca recibe dos asientos.
- Administración completa de retos: alta, edición, activación, desactivación y eliminación protegida cuando existe historial.
- Ranking real por persona y por grupo, con empates, y estadísticas de participaciones y puntos.
- Inicialización automática de SQLite, retos de demostración y migraciones idempotentes.

Quedan fuera del alcance las recompensas monetarias y la verificación automática de residuos mediante fotografías.

## Tecnologías

HTML5, CSS propio en `public/assets/estilos.css`, JavaScript nativo y PHP 8.x con SQLite mediante PDO. No requiere Composer, dependencias de PHP ni recursos de interfaz externos: la tipografía usa fuentes del sistema y no hay CDN, fuentes remotas ni iconos de librerías.

## Requisitos

- PHP 8.1 o superior con las extensiones `pdo_sqlite` y `sqlite3`.
- Python 3 únicamente para ejecutar las pruebas HTTP.
- Navegador moderno. El estilo carga desde `public/assets/estilos.css` y funciona sin conexión a internet.

## Ejecución local

```sh
git clone https://github.com/MarioDiazRamos/EcoReto.git
cd EcoReto
php -S 127.0.0.1:8000 -t public
```

Abrir `http://127.0.0.1:8000/index.php`. En la primera petición se crea `storage/ecoreto.sqlite`, se aplican las migraciones y se siembran los seis retos de demostración. Detener el servidor con `Ctrl+C`.

### Cuentas de demostración

En una base nueva, la primera visita crea la cuenta `admin` con contraseña temporal `admin`. Inicia sesión en `/login.php` y cámbiala antes de usar el panel. El cambio exige una nueva contraseña de al menos 12 caracteres y también queda disponible después en “Mi cuenta”.

**Esta credencial conocida es exclusivamente para demostraciones locales. No despliegues la aplicación en internet ni en una red compartida mientras exista la cuenta inicial `admin/admin`.** El auto-registro de la pantalla `/registro.php` sólo crea cuentas de participante; no permite asignar roles administrativos.

Las personas pueden crear su propia cuenta desde “Regístrate como participante” en la pantalla de acceso. El alta pide nombre visible, usuario y contraseña; no requiere comandos de terminal.

Para poblar el ranking con cuentas y grupos de ejemplo durante pruebas, se mantiene este comando opcional:

```sh
php scripts/crear_usuarios_demo.php
```

El comando crea `rodo_demo` (participante) y `mod_demo` (moderador), imprime sus claves y los asigna a dos grupos de ejemplo para el ranking por grupo. No es necesario para registrar usuarios ni para usar la cuenta `admin`. Si las cuentas ya existen, conserva sus claves y sólo completa el grupo cuando falta.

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

### Reiniciar la base local

La base está fuera de la raíz pública y excluida de Git. Para volver a empezar:

```sh
rm -f storage/ecoreto.sqlite
php scripts/crear_usuarios_demo.php
```

La siguiente petición vuelve a crear el esquema y los retos semilla. También se puede indicar otra ubicación con la variable `ECORETO_DB`.

## Pruebas

Suite completa (PHP y HTTP, con servidor y base temporal aislada):

```sh
bash tests/ejecutar_todas.sh
```

Pruebas individuales:

```sh
php tests/smoke.php
php tests/retos_estado.php
php tests/participaciones_db.php
php tests/participaciones_funciones.php
php tests/participaciones_fechas.php
php tests/participaciones_integracion.php
php tests/retos_admin.php
php tests/ranking.php
python3 tests/moderacion_http.py
python3 tests/admin_retos_http.py
python3 tests/http_smoke.py http://127.0.0.1:8000
```

Resultados de la revisión actual (02/12/2026): 113 comprobaciones PHP correctas, 57 comprobaciones HTTP del catálogo y dos recorridos HTTP completos de moderación y administración. Las pruebas HTTP levantan servidores con copias temporales del proyecto, por lo que no modifican la base local.

## Estructura

```text
public/       Páginas y punto de entrada del servidor
public/assets Hoja de estilos local y JavaScript del menú móvil
src/          Funciones de catálogo, participaciones, moderación, retos y ranking
database/     Migraciones SQL idempotentes
scripts/      Cuentas de demostración y comprobación de autenticación
storage/      Base SQLite y sesiones locales (excluidas de Git)
tests/        Pruebas PHP y HTTP
docs/         Backlog, modelo de datos y documentos de entrega
```

## Documentación

- [Backlog y calendario](docs/BACKLOG.md)
- [Modelo de datos y reglas de puntuación](docs/MODELO.md)
- [Guía de estilo visual](docs/GUIA-ESTILO-VISUAL.md)
- [Entrega final, pruebas y demostración](docs/ENTREGA-FINAL.md)
- [HU-02: participaciones](docs/HU-02.md)
- [HU-04: administración de retos](docs/HU-04.md)
- [HU-05: ranking y estadísticas](docs/HU-05.md)
- [Integrantes y responsabilidades](docs/EQUIPO.md)
- [Primera entrega](docs/ENTREGA-01.md)
- [Historias de usuario](https://github.com/MarioDiazRamos/EcoReto/issues)
