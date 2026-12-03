# EcoReto — Entrega final

- **Proyecto** · 05 — EcoReto, Aplicaciones de Internet 2026
- **Equipo** · Francisco Javier Zavala Martinez, Juan Rodolfo Mozqueda Lozano, Karlo Silvestre De la cruz Flores y Mario Diaz Ramos
- **Revisión** · 3 de diciembre de 2026. Verificación local el 2 de diciembre
- **Repositorio** · [EcoReto en GitHub](https://github.com/MarioDiazRamos/EcoReto)
- **Rama de integración** · `develop` y `master` (`v1.0.0`)
- **Demostración local** · `http://127.0.0.1:8000/index.php`

## 1. Objetivo de esta entrega

Demostrar el MVP completo con SQLite real. Una persona puede explorar retos, registrar una evidencia y consultar su estado. Un moderador puede revisar la evidencia y administrar los retos. Una aprobación se refleja en el historial y en el ranking, incluso después de recargar.

## 2. Funcionalidades implementadas

| Historia/Issue | Qué hace | Responsable | Rama feature | PR | Estado |
|---|---|---|---|---|---|
| [HU-01 · #1](https://github.com/MarioDiazRamos/EcoReto/issues/1) | Catálogo, búsqueda, filtros y detalle. La preparación final agrega estados, destacado, orden y navegación responsiva con Tailwind y Google Fonts. | Mario Diaz Ramos. Rediseño por Karlo Silvestre De la cruz Flores | `feature/catalogo-navegacion`, `feature/final` | [#8](https://github.com/MarioDiazRamos/EcoReto/pull/8) para la base. [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) para el rediseño | Integrada en `develop` mediante [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) |
| [HU-02 · #2](https://github.com/MarioDiazRamos/EcoReto/issues/2) | Registro e historial de evidencias en SQLite, con privacidad, vigencia y control de duplicados. | Karlo Silvestre De la cruz Flores | `feature/HU-02-participaciones`, `feature/HU-02-validacion-fechas` | [#14](https://github.com/MarioDiazRamos/EcoReto/pull/14), [#16](https://github.com/MarioDiazRamos/EcoReto/pull/16) | Integrada |
| [HU-03 · #3](https://github.com/MarioDiazRamos/EcoReto/issues/3) | Sesiones y moderación. La preparación final incorpora registro y configuración segura del administrador inicial. | Juan Rodolfo Mozqueda Lozano. Cambios de cuentas por Karlo Silvestre De la cruz Flores | `feature/hu-03-autenticacion-moderacion`, `feature/hu-03-moderacion-participaciones`, `feature/final` | [#11](https://github.com/MarioDiazRamos/EcoReto/pull/11), [#15](https://github.com/MarioDiazRamos/EcoReto/pull/15) para la base. [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) para los cambios de cuentas | Integrada en `develop` mediante [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) |
| [HU-04 · #4](https://github.com/MarioDiazRamos/EcoReto/issues/4) | Alta, edición, activación, desactivación y borrado protegido de retos. | Francisco Javier Zavala Martinez | `feature/HU-04/05` | [#19](https://github.com/MarioDiazRamos/EcoReto/pull/19) | Integrada |
| [HU-05 · #5](https://github.com/MarioDiazRamos/EcoReto/issues/5) | Ranking y estadísticas reales por persona y grupo. | Mario Diaz Ramos, con integración por Francisco Javier Zavala Martinez | `feature/HU-04/05` | [#19](https://github.com/MarioDiazRamos/EcoReto/pull/19) | Integrada |
| [HU-06 · #6](https://github.com/MarioDiazRamos/EcoReto/issues/6) | Asigna puntos por aprobación mediante una transacción y protege contra duplicados. | Juan Rodolfo Mozqueda Lozano | `feature/hu-03-moderacion-participaciones` | [#15](https://github.com/MarioDiazRamos/EcoReto/pull/15) | Integrada |
| [HU-07 · #7](https://github.com/MarioDiazRamos/EcoReto/issues/7) | Instalación reproducible, esquema, suite y evidencia final. | Francisco Javier Zavala Martinez y equipo. Preparación de entrega por Karlo Silvestre De la cruz Flores | `feature/final` | [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) | Integrada en `develop` mediante [#22](https://github.com/MarioDiazRamos/EcoReto/pull/22) |

## 3. Instrucciones para ejecutar

1. Verifica PHP 8.1 o superior con `pdo_sqlite` y `sqlite3`. Python 3 se usa para las pruebas. Node.js 20 o superior se usa solo para regenerar Tailwind.
2. Para revisar la preparación, clona el repositorio con `git clone https://github.com/MarioDiazRamos/EcoReto.git` y selecciona la etiqueta `v1.0.0` con `git switch --detach v1.0.0`.
3. Si quieres preparar el ranking por grupo, ejecuta `php scripts/crear_usuarios_demo.php`. El comando inicializa SQLite e imprime las claves de `rodo_demo` y `mod_demo` al crearlas. Guárdalas fuera del repositorio.
4. Inicia `php -S 127.0.0.1:8000 -t public` y abre `http://127.0.0.1:8000/index.php`. La aplicación aplica las migraciones y las semillas automáticamente. No hay variables obligatorias. `ECORETO_DB` y `ECORETO_SESIONES` permiten aislar la demostración.
5. Para probar el alta desde la interfaz, abre `/registro.php`. Para configurar el administrador inicial, ejecuta `php scripts/crear_admin.php` y usa la clave temporal generada para ingresar como `admin`. Cambia la contraseña en `/login.php` para habilitar los paneles protegidos.

El [README](../README.md#ejecución-local) incluye un ejemplo de base aislada para Windows y macOS/Linux. El CSS compilado se incluye en el repositorio.

## 4. Modelo de datos y cambios en esta revisión

El modelo relaciona grupos, participantes, retos, participaciones, validaciones y puntos. `ajustes` conserva la marca de siembra. La migración `005` agrega `credenciales_cuenta`, con una fila por cuenta cuando hace falta registrar si debe cambiar su contraseña. Las contraseñas se guardan mediante hash. Un reto con historial se puede desactivar y su borrado queda bloqueado.

[Modelo de datos](MODELO.md) · [Esquema completo SQLite](../database/schema.sql) · [Migración 005](../database/005_seguridad_cuentas.sql) · [Datos semilla sintéticos](../src/retos.php)

## 5. Evidencia de pruebas

Ejecuta `python tests/ejecutar_todas.py` desde la raíz. El 2 de diciembre, la ejecución en Windows con PHP 8.4 y Python 3.12 completó nueve archivos PHP y cuatro scripts HTTP. El recorrido del catálogo dio **58 comprobaciones correctas** y **30 rutas internas**. La suite usa bases aisladas.

| ID | Acción | Resultado esperado | Resultado obtenido | Evidencia | Estado |
|---|---|---|---|---|---|
| T-01 | Abrir el catálogo con una base nueva | Seis retos con fechas, puntos y estado | HTTP 200, seis tarjetas y orden explícito | [Prueba HTTP](../tests/http_smoke.py) | Aprobada |
| T-02 | Buscar `agua` y quitar el filtro | Resultados filtrados y control para volver al catálogo | Se mostró la coincidencia y el enlace “Quitar la búsqueda” | [Prueba HTTP](../tests/http_smoke.py) | Aprobada |
| T-03 | Enviar una categoría inválida, un identificador negativo o consultar un reto inexistente | HTTP 400 para entradas inválidas y 404 para reto inexistente | Se observaron los códigos esperados y un mensaje de recuperación | [Prueba HTTP](../tests/http_smoke.py) | Aprobada · negativa |
| T-04 | Registrar una evidencia válida y reabrir SQLite | Una participación persistente en estado pendiente | Se recuperó la participación después de reabrir la base | [Prueba de integración](../tests/participaciones_integracion.php) | Aprobada |
| T-05 | Participar fuera de la vigencia o repetir el envío | Rechazo y conservación de los registros válidos | Los rechazos dejaron la base intacta y se aceptaron el primer y último día | [Prueba de fechas](../tests/participaciones_fechas.php) | Aprobada · negativa y de borde |
| T-06 | Consultar una participación pendiente en el ranking | La evidencia pendiente suma cero puntos | La persona permaneció con cero puntos y sin aprobaciones | [Prueba de ranking](../tests/ranking.php) | Aprobada |
| T-07 | Aprobar una evidencia dos veces | Una aprobación exitosa, segundo intento HTTP 409, un solo asiento de puntos | Segundo intento rechazado y un único asiento persistente | [Prueba de moderación](../tests/moderacion_http.py) | Aprobada · negativa |
| T-08 | Moderar sin permisos, sin CSRF o una evidencia propia | HTTP 403 por rol o CSRF y HTTP 409 por evidencia propia | Se observaron los tres rechazos | [Prueba de moderación](../tests/moderacion_http.py) | Aprobada · negativa |
| T-09 | Iniciar sesión con la clave temporal del administrador | Redirección al cambio de contraseña. Acceso a los paneles después de cambiarla | Ambos paneles quedaron bloqueados hasta completar el cambio | [Prueba de cuentas](../tests/cuentas_http.py) | Aprobada · límite de acceso |
| T-10 | Registrar una cuenta desde la interfaz | Alta de participante que puede iniciar sesión sin permisos administrativos | Inicio de sesión correcto y panel de administración bloqueado | [Prueba de cuentas](../tests/cuentas_http.py) | Aprobada |
| T-11 | Editar un reto e intentar borrar uno con participaciones | Edición guardada y borrado protegido | Cambios persistentes y reto con historial conservado | [Prueba del CRUD](../tests/admin_retos_http.py) | Aprobada · negativa |
| T-12 | Aplicar `schema.sql` en SQLite vacío | Mismo esquema que las migraciones | Tablas, índices y restricciones equivalentes | [Prueba de esquema](../tests/participaciones_db.php) | Aprobada |
| T-13 | Abrir catálogo, ranking y registro en escritorio o móvil | Sin desbordamiento de la página. Menú móvil abre y cierra con Esc | Verificado en Chrome a 320, 390 y 1366 px, según la pantalla. Cargaron DM Sans y Fraunces | [Escritorio](evidencias/revision-final/10_catalogo-tailwind-escritorio.png), [móvil](evidencias/revision-final/11_catalogo-tailwind-movil.png), [ranking con 45 puntos](evidencias/revision-final/12_ranking-tailwind.png), [registro](evidencias/revision-final/13_registro-tailwind.png) | Aprobada |

[Salida completa de la suite](evidencias/revision-final/resultados.txt)

**Incidencias corregidas**

- En Windows la prueba de cuentas intentaba borrar una base SQLite que seguía abierta por la conexión compartida. Ahora usa una conexión en memoria. La suite completa termina correctamente.
- El prototipo del rediseño reemplazaba Tailwind. Esta versión usa Tailwind compilado y fuentes de Google en todas las vistas.
- La clave inicial conocida se sustituyó por una aleatoria que se genera mediante CLI. Las pruebas cubren la reserva del usuario `admin`, el alta única y el cambio obligatorio.

## 6. GitHub y release

- Base de integración de esta rama: [`54deae3`](https://github.com/MarioDiazRamos/EcoReto/commit/54deae3). Historial por funcionalidad en los PR de la tabla y en los [issues de EcoReto](https://github.com/MarioDiazRamos/EcoReto/issues).
- La preparación separa el [commit del rediseño](https://github.com/MarioDiazRamos/EcoReto/commit/24b391c) del [commit de cuentas](https://github.com/MarioDiazRamos/EcoReto/commit/8534cf0). El [PR #21](https://github.com/MarioDiazRamos/EcoReto/pull/21) es la referencia del trabajo original.
- El [PR #22](https://github.com/MarioDiazRamos/EcoReto/pull/22) integró `feature/final` en `develop`.
- Tras integrar las funcionalidades, crear `release/1.0.0` desde `develop`, abrir PR a `master`, etiquetar el commit fusionado como `v1.0.0` y reintegrar los ajustes del release a `develop` mediante PR. Registrar aquí los enlaces al publicarlos.

## 7. Problemas conocidos, pendientes y riesgos

- El catálogo y los formularios funcionan sin internet con Tailwind local. Si Google Fonts no responde, el navegador usa las fuentes de respaldo.
- Las evidencias se revisan manualmente y son de texto. Para ensayar con un reto vencido, crea un reto de demostración con vigencia actual desde el panel.
- La salida HTTP cubre HTML, sesión y persistencia. Las capturas y las comprobaciones en Chrome acompañan esa evidencia visual.
- La demo usa el servidor PHP local y una base aislada. La versión final se publica mediante `release/1.0.0` y la etiqueta `v1.0.0` en `master`.

## 8. Participación por integrante

| Integrante | Tarea | Commit | Evidencia |
|---|---|---|---|
| Mario Diaz Ramos | Catálogo, búsqueda y navegación. Responsable de mostrar el ranking | [`8c8374b`](https://github.com/MarioDiazRamos/EcoReto/commit/8c8374b) | [PR #8](https://github.com/MarioDiazRamos/EcoReto/pull/8) y T-01/T-02 |
| Karlo Silvestre De la cruz Flores | Persistencia de participaciones, validación de fechas, interfaz y cuentas | [`7ff58e2`](https://github.com/MarioDiazRamos/EcoReto/commit/7ff58e2), [`a736418`](https://github.com/MarioDiazRamos/EcoReto/commit/a736418), [`24b391c`](https://github.com/MarioDiazRamos/EcoReto/commit/24b391c) y [`8534cf0`](https://github.com/MarioDiazRamos/EcoReto/commit/8534cf0) | [PR #14](https://github.com/MarioDiazRamos/EcoReto/pull/14), [PR #22](https://github.com/MarioDiazRamos/EcoReto/pull/22), T-04/T-05 y capturas |
| Juan Rodolfo Mozqueda Lozano | Permisos, moderación y puntos | [`7df64bd`](https://github.com/MarioDiazRamos/EcoReto/commit/7df64bd) | [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) y T-07/T-08 |
| Francisco Javier Zavala Martinez | Administración de retos e integración de ranking y entrega | [`cf6b61a`](https://github.com/MarioDiazRamos/EcoReto/commit/cf6b61a) | [PR #19](https://github.com/MarioDiazRamos/EcoReto/pull/19) y T-11 |

## 9. Guion de demostración

Antes de iniciar, preparar una base aislada, las dos cuentas demo y un reto abierto que todavía no tenga participaciones.

| Tiempo | Integrante | Recorrido |
|---|---|---|
| 0:00–1:30 | Mario | Mostrar catálogo, búsqueda y filtro. Abrir un reto vigente y explicar fechas y puntos. Mostrar la navegación en ancho móvil. |
| 1:30–3:30 | Karlo | Entrar como participante, registrar una evidencia, mostrar el estado pendiente con cero puntos y recargar el historial. Intentar registrar otra evidencia en el mismo reto para mostrar el error validado. |
| 3:30–5:45 | Juan Rodolfo | Entrar como moderador en otra sesión, aprobar la evidencia y explicar el registro transaccional. Mostrar que queda fuera de pendientes y que una segunda aprobación se rechaza. |
| 5:45–7:30 | Francisco Javier | Crear, editar y desactivar un reto de muestra. Intentar borrar uno con historial y mostrar el mensaje de protección. |
| 7:30–8:30 | Mario | Recargar el historial del participante y abrir el ranking por persona y grupo para comprobar la actualización de puntos. |
| 8:30–9:30 | Equipo | Mostrar el resultado de las pruebas y los PR. Después de publicar la versión, mostrar `release/1.0.0`, su integración y `v1.0.0` sobre `master`. |
