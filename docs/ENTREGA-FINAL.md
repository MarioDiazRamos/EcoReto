# EcoReto — Entrega final

**Proyecto:** 05 — EcoReto · Aplicaciones de Internet 2026  
**Fecha de esta revisión:** 29 de noviembre de 2026  
**Equipo:** Francisco Javier Zavala Martinez; Juan Rodolfo Mozqueda Lozano; Karlo Silvestre De la cruz Flores; Mario Diaz Ramos  
**Repositorio:** https://github.com/MarioDiazRamos/EcoReto  
**Rama de integración:** `develop`  
**Demostración local:** `http://127.0.0.1:8000/index.php`

## Objetivo y alcance

Completar el MVP de EcoReto: catálogo navegable, registro autenticado de evidencias, moderación con asignación transaccional de puntos, administración de retos y ranking real por persona y grupo.

## Funcionalidades entregadas

| Historia | Funcionalidad | Implementación | Estado |
|---|---|---|---|
| HU-01 | Catálogo, búsqueda, filtros, detalle y navegación | `src/catalogo.php`, `public/index.php`, `public/reto.php` | Integrada |
| HU-02 | Registro y consulta persistente de participaciones | `src/participaciones.php`, `public/participar.php`, `public/pendiente.php` | Integrada |
| HU-03 | Autenticación, roles y moderación | `src/autenticacion.php`, `src/moderacion.php`, `public/login.php`, `public/moderacion.php` | Integrada y ampliada |
| HU-04 | Administración de retos (CRUD) | `src/retos_admin.php`, `public/admin_retos.php`, `database/004_administracion.sql` | Implementada y probada |
| HU-05 | Ranking y estadísticas reales | `src/ranking.php`, `public/ranking.php` | Implementada y probada |
| HU-06 | Puntos por aprobación sin duplicaciones | `src/moderacion.php`, tablas `validaciones` y `puntos` | Integrada |
| HU-07 | Pruebas, instalación y entrega | `tests/`, `scripts/`, documentación | Completa en el árbol de trabajo |

## Flujos principales

1. **Catálogo:** búsqueda por texto normalizada, filtro por categoría, detalle con estado Abierto, Próximamente o Cerrado.
2. **Participación:** sólo con sesión iniciada; evidencia de 10 a 1000 caracteres; fechas de Ciudad de México; sin duplicados por persona y reto.
3. **Moderación:** el moderador no puede revisar su propia evidencia; la aprobación cambia el estado, registra la validación y crea el asiento de puntos en una sola transacción.
4. **Historial:** cada persona consulta únicamente sus evidencias, con estado, puntos y motivo de la revisión.
5. **Administración:** alta, edición, activación, desactivación y borrado protegido de retos.
6. **Ranking:** suma de puntos aprobados por persona y por grupo, con empates y estadísticas generales.

## Instalación y ejecución

Requisitos: PHP 8.1 o superior con `pdo_sqlite` y `sqlite3`; Python 3 para las pruebas HTTP; navegador con internet para los estilos CDN.

```sh
git clone https://github.com/MarioDiazRamos/EcoReto.git
cd EcoReto
php -S 127.0.0.1:8000 -t public
```

Abrir `http://127.0.0.1:8000/index.php`. La primera petición crea `storage/ecoreto.sqlite`, aplica las migraciones y siembra seis retos.

Cuentas de demostración:

```sh
php scripts/crear_usuarios_demo.php
```

El comando imprime las claves de `rodo_demo` (participante) y `mod_demo` (moderador) y crea dos grupos de ejemplo.

## Demostración sugerida

1. Abrir el catálogo y buscar `agua`; probar el filtro `Residuos`.
2. Abrir un reto y mostrar su estado y puntos.
3. Iniciar sesión como `rodo_demo`.
4. Registrar una evidencia en un reto abierto; comprobar el mensaje de estado pendiente y cero puntos.
5. Consultar `/pendiente.php` y el detalle de la participación.
6. Cerrar sesión e iniciar como `mod_demo`.
7. En `/moderacion.php`, revisar la evidencia y aprobarla.
8. Volver a la cuenta de participante y comprobar estado Aprobada y puntos otorgados.
9. Abrir `/ranking.php` y mostrar el ranking por persona y por grupo.
10. En `/admin_retos.php`, crear un reto, editarlo, desactivarlo y reactivarlo; intentar eliminar un reto con participaciones y explicar la protección del historial.

## Matriz de pruebas

Suite completa:

```sh
bash tests/ejecutar_todas.sh
```

| Archivo | Tipo | Comprobaciones | Qué verifica |
|---|---|---|---|
| `tests/smoke.php` | PHP | 14 | Catálogo semilla aislado, búsqueda, filtros, validación y escape |
| `tests/participaciones_db.php` | PHP | 6 | Esquema, claves foráneas, estado inicial y restricciones |
| `tests/participaciones_funciones.php` | PHP | 16 | Registro, privacidad, duplicados, límites y UTF-8 |
| `tests/participaciones_fechas.php` | PHP | 10 | Vigencias, días límite, retos inactivos y zona horaria |
| `tests/participaciones_integracion.php` | PHP | 10 | Autenticación, persistencia y escape de extremo a extremo |
| `tests/retos_admin.php` | PHP | 21 | CRUD, fechas reales, puntos, borrado protegido y siembra única |
| `tests/ranking.php` | PHP | 14 | Puntos aprobados, empates, grupos y estadísticas |
| `tests/moderacion_http.py` | HTTP | Recorrido completo | Roles, CSRF, aprobación, rechazo, autoría, reversión y puntos |
| `tests/admin_retos_http.py` | HTTP | Recorrido completo | Autorización, CSRF, alta, edición, activación y borrado |
| `tests/http_smoke.py` | HTTP | 41 | Rutas, formularios, errores 400/404, escape, ranking y navegación |

**Resultado:** 91 comprobaciones PHP correctas, 41 comprobaciones HTTP del catálogo correctas y dos recorridos HTTP completos sin fallos. Las pruebas aíslan la base mediante `ECORETO_DB` y copias temporales del proyecto.

La salida de la última ejecución está en [evidencias/revision-final/resultados.txt](evidencias/revision-final/resultados.txt).

## Capturas de pantalla

| Captura | Pantalla |
|---|---|
| [01_catalogo.png](evidencias/revision-final/01_catalogo.png) | Catálogo con búsqueda y filtros |
| [02_busqueda_agua.png](evidencias/revision-final/02_busqueda_agua.png) | Búsqueda por `agua` |
| [03_detalle_reto.png](evidencias/revision-final/03_detalle_reto.png) | Detalle de un reto abierto |
| [04_ranking_real.png](evidencias/revision-final/04_ranking_real.png) | Ranking real por persona y grupo |
| [05_historial_participante.png](evidencias/revision-final/05_historial_participante.png) | Historial con una evidencia aprobada y una pendiente |
| [06_moderacion_pendientes.png](evidencias/revision-final/06_moderacion_pendientes.png) | Panel de moderación con evidencia pendiente |
| [07_admin_retos.png](evidencias/revision-final/07_admin_retos.png) | Administración de retos con CRUD |
| [08_login.png](evidencias/revision-final/08_login.png) | Inicio de sesión |
| [09_formulario_participacion.png](evidencias/revision-final/09_formulario_participacion.png) | Formulario de participación |

Las capturas se generaron con Chrome sin interfaz sobre una base temporal y datos de demostración. No forman parte de la suite automatizada.

## Calidad y seguridad

- Consultas preparadas PDO en todas las escrituras.
- Escape HTML con `htmlspecialchars(ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- CSRF en todos los formularios de escritura y rotación del token tras cada operación.
- Contraseñas con `password_hash()` y verificación con `password_verify()`.
- Regeneración del identificador de sesión al iniciar sesión.
- Sesiones almacenadas en `storage/sessions` para evitar fallos en instalaciones donde `/var/lib/php/sessions` no es escribible.
- Autorización por rol comprobada en el servidor, no sólo en la interfaz.
- Claves foráneas activas y `busy_timeout` en SQLite.
- Base fuera de la raíz pública y excluida de Git.

## Limitaciones conocidas

- Tailwind CSS y las fuentes se cargan desde CDN; sin internet la página conserva el contenido pero no el estilo.
- La verificación de evidencias es manual y textual; no hay carga ni análisis automático de fotografías.
- Las pruebas HTTP no usan un motor de navegador: verifican HTML, estados y persistencia, no la pintura visual.
- No se implementan recompensas monetarias.

## Lista de entrega

- [x] HU-04 con CRUD validado y protegido.
- [x] HU-05 con ranking y estadísticas reales.
- [x] Pruebas automatizadas de las ocho historias y runner único.
- [x] Instalación reproducible y cuentas de demostración.
- [x] Documentación de modelo, backlog, HU-02, HU-04, HU-05 y entrega final.
- [x] Verificación HTTP de todas las rutas y flujo completo participación → aprobación → ranking.
- [ ] Commit y Pull Request de esta revisión a `develop`.
- [ ] Etiqueta `release/1.0.0` y actualización de `master`.
