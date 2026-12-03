# Modelo de datos de EcoReto

La persistencia utiliza SQLite mediante PDO para gestionar
grupos, participantes, retos y participaciones.

Los moderadores administran el catálogo desde la interfaz:
crean, editan, activan, desactivan y eliminan retos sin perder
el historial de participaciones.

La HU-02 implementa el registro y la consulta persistente de
participaciones, relacionando cada evidencia con un usuario
y un reto existente.

La HU-03 valida evidencias, la HU-06 asigna puntos de forma
transaccional y la HU-05 calcula el ranking y las estadísticas
con los asientos persistentes. Las secciones siguientes describen
cada implementación.


## Entidades

| Entidad | Campos | Restricciones y relaciones |
|---|---|---|
| grupos | id PK, nombre | Un grupo agrupa participantes |
| participantes | id PK, usuario UNIQUE, nombre_visible, grupo_id FK nullable, rol, password_hash | Rol participante o moderador; usuario único sin distinguir mayúsculas |
| retos | id PK, titulo, descripcion, categoria, fecha_inicio, fecha_fin, puntos, evidencia, activo | Puntos enteros positivos; inicio anterior o igual al cierre |
| ajustes | clave PK, valor | Marca de inicialización de las semillas y configuración interna |
| participaciones | id PK, reto_id FK, participante_id FK, evidencia_textual, estado, creada_en | Una participación por usuario y reto; evidencia de 10 a 1000 caracteres; estado inicial pendiente, con estados posibles aprobada y rechazada |
| validaciones | id PK, participacion_id FK UNIQUE, moderador_id FK, decision, motivo, validada_en | Una decisión final por participación; moderador distinto del autor |
| puntos | id PK, participacion_id FK UNIQUE, participante_id FK, valor, otorgados_en | Un asiento por participación aprobada |
| credenciales_cuenta | participante_id PK y FK, debe_cambiar_clave | Marca 0 o 1. La fila se elimina junto con su cuenta y la ausencia de fila equivale a 0 |

Relaciones: grupos 1:N participantes; retos 1:N participaciones; participantes 1:N participaciones y 0:1 credenciales_cuenta; participaciones 0:1 validaciones y 0:1 asientos de puntos.

El [esquema completo](../database/schema.sql) corresponde a las cinco [migraciones](../database/). La [migración 005](../database/005_seguridad_cuentas.sql) agrega el estado de contraseña sin cambiar el hash ni el rol de cuentas existentes. El [comando de configuración](../scripts/crear_admin.php) crea el moderador inicial con esa marca. El cambio de contraseña actualiza el hash y desactiva la marca en la misma transacción.

## Implementación de HU-02: Participaciones

La historia de usuario HU-02 implementa el registro y consulta
persistente de evidencias de participación.

### Tabla participaciones

La tabla se define en `database/002_participaciones.sql`
y contiene los siguientes campos:

| Campo | Tipo | Descripción |
|---|---|---|
| id | INTEGER PRIMARY KEY | Identificador único |
| reto_id | INTEGER NOT NULL | Referencia al reto |
| participante_id | INTEGER NOT NULL | Referencia al usuario |
| evidencia_textual | TEXT NOT NULL | Evidencia de 10 a 1000 caracteres |
| estado | TEXT NOT NULL | Pendiente, aprobada o rechazada |
| creada_en | TEXT NOT NULL | Fecha y hora de creación |

### Relaciones y restricciones

- Cada participación pertenece a un reto existente.
- Cada participación pertenece a un usuario registrado.
- La restricción UNIQUE(reto_id, participante_id) impide duplicados.
- La evidencia textual debe contener entre 10 y 1000 caracteres.
- El estado inicial de una participación es pendiente.
- Las claves foráneas mantienen la integridad referencial.
- Se utiliza un índice para consultar participaciones por usuario.

### Registro de participaciones

El registro se realiza desde `public/participar.php`.

El usuario debe iniciar sesión antes de registrar una evidencia.

El servidor valida el reto, el participante y la evidencia
antes de realizar la inserción mediante consultas preparadas PDO.

Los formularios utilizan protección CSRF para evitar
solicitudes no autorizadas.

### Consulta de participaciones

Las consultas se implementan en `src/participaciones.php`.

Las funciones principales son:

- registrarParticipacion(): valida y guarda una evidencia.
- listarParticipaciones(): obtiene el historial de un usuario.
- obtenerParticipacion(): obtiene una participación específica.

La página `public/pendiente.php` permite consultar el historial
y el detalle de las participaciones registradas.

Cada usuario solamente puede consultar sus propias evidencias.

### Estados de participación

- pendiente: evidencia registrada, todavía sin validación.
- aprobada: evidencia aceptada por un moderador.
- rechazada: evidencia no aceptada por un moderador.

La HU-02 permite almacenar y visualizar estos estados.

La modificación de los estados se implementa en HU-03 mediante
el panel de moderación.

La asignación de puntos se implementa en HU-06 dentro de la misma
transacción de la aprobación.

### Pruebas

Las pruebas de HU-02 se encuentran en:

- tests/participaciones_db.php
- tests/participaciones_funciones.php
- tests/participaciones_integracion.php

Se verifican persistencia, validaciones, privacidad,
prevención de duplicados e integración con autenticación.

## Implementación de HU-03 y HU-06: moderación y puntos

La revisión se implementa en `src/moderacion.php` y se expone en
`public/moderacion.php`.

- `pendientesDeRevision()` lista evidencias pendientes y excluye
  las del propio moderador.
- `revisarParticipacion()` valida la decisión y el motivo, y
  comprueba el rol de moderador dentro de la misma sentencia.
- La transición sólo se acepta desde `pendiente`; una segunda
  decisión se rechaza con un conflicto.
- La aprobación inserta el asiento en `puntos` con el valor del
  reto leído en el servidor.
- El cambio de estado, la validación y el asiento de puntos se
  ejecutan en una transacción; cualquier fallo revierte todo.
- `validaciones.participacion_id` y `puntos.participacion_id` son
  UNIQUE, por lo que una participación no puede tener dos decisiones
  ni dos asientos aunque se repita la solicitud.

## Implementación de HU-04: administración de retos

Las reglas y operaciones viven en `src/retos_admin.php`; la interfaz
protegida está en `public/admin_retos.php`.

| Función | Responsabilidad |
|---|---|
| `fechaIsoValida()` | Comprueba formato y existencia real de la fecha (rechaza 2026-02-30) |
| `validarReto()` | Normaliza y valida título, categoría, puntos, fechas, descripción y evidencia |
| `listarRetosAdmin()` | Lista retos activos e inactivos con conteos de participaciones y pendientes |
| `crearReto()` | Inserta un reto activo y devuelve su identificador |
| `actualizarReto()` | Actualiza los campos editables de un reto existente |
| `cambiarActivoReto()` | Activa o desactiva sin borrar historial |
| `eliminarReto()` | Borra sólo si no hay participaciones; si las hay, indica desactivar |

Reglas de la administración:

- Sólo una sesión con rol `moderador` accede al panel; toda
  escritura exige token CSRF.
- Las fechas deben existir en el calendario y el cierre no puede
  ser anterior al inicio.
- Los puntos son enteros entre 1 y 1000.
- Los retos con participaciones no se eliminan: se desactivan para
  conservar evidencias, validaciones y puntos.
- Los retos desactivados desaparecen del catálogo público, pero
  siguen visibles en la administración y en el historial.
- La migración `004_administracion.sql` crea la tabla `ajustes` y
  un índice por estado. La marca `semillas` garantiza que los retos
  de demostración se inserten una sola vez y no reaparezcan tras
  un borrado intencional.

## Implementación de HU-05: ranking y estadísticas

El cálculo se concentra en `src/ranking.php` y se presenta en
`public/ranking.php`.

- `rankingPersonas()` suma únicamente asientos de puntos asociados
  con participaciones aprobadas. Incluye a las personas sin puntos
  para que el ranking sea transparente.
- `rankingGrupos()` suma los puntos aprobados de los integrantes de
  cada grupo; los grupos sin integrantes aparecen con cero.
- `asignarPosiciones()` comparte posición en caso de empate con el
  criterio de competencia: 1, 1, 3, 4.
- `estadisticasRanking()` devuelve participantes, retos activos,
  participaciones totales, pendientes, aprobadas, rechazadas y
  puntos otorgados.
- El ranking no almacena totales: siempre se deriva de `puntos`,
  por lo que aprobar dos veces no puede duplicar el puntaje y una
  modificación posterior del valor del reto no altera lo ya
  otorgado.

## Reglas de puntuación y moderación

1. Una participación pendiente o rechazada aporta cero puntos.
2. Solo un moderador puede aprobar o rechazar; no puede validar su propia evidencia.
3. La aprobación asigna puntos una sola vez, incluso al repetir la solicitud.
4. El valor otorgado se obtiene del reto en el servidor y se conserva en `puntos.valor`.
5. La aprobación y el asiento de puntos se guardan en la misma transacción; un fallo revierte ambos cambios.
6. El ranking suma los asientos asociados con participaciones aprobadas, por persona o grupo.

## Integridad y acceso

Activar claves foráneas con `PRAGMA foreign_keys=ON`. Utilizar consultas preparadas PDO, validación en servidor y una restricción única por participación en la tabla de puntos. Comprobar la transición desde pendiente antes de registrar la decisión.

Las operaciones de escritura requieren autorización y protección CSRF. La autenticación utilizará sesiones y `password_hash()` / `password_verify()`. La base local estará en `storage/`, fuera de la raíz pública y excluida de Git.

## Políticas propuestas

- Permitir una participación por persona y reto.
- Compartir posición en el ranking cuando haya empate.
- Desactivar los retos con participaciones para conservar el historial.

## Datos de demostración

El catálogo contiene seis retos de ejemplo con fechas fijas de noviembre y diciembre de 2026. Los retos se siembran una sola vez al inicializar la base.

`scripts/crear_usuarios_demo.php` crea las cuentas `rodo_demo` (participante) y `mod_demo` (moderador), dos grupos de ejemplo y las claves de acceso. El ranking no contiene datos ficticios: se calcula en cada petición a partir de las participaciones aprobadas y sus asientos en `puntos`. Al iniciar sin participaciones, el ranking muestra a las personas registradas con cero puntos.
