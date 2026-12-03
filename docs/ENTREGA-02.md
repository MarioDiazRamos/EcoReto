# EcoReto — Segunda revisión

- **Revisión** · 26 de noviembre de 2026
- **Equipo** · Francisco Javier Zavala Martinez, Juan Rodolfo Mozqueda Lozano, Karlo Silvestre De la cruz Flores y Mario Diaz Ramos
- **Versión revisada** · `develop`, commit [`819afeb`](https://github.com/MarioDiazRamos/EcoReto/commit/819afeb)
- **Repositorio** · [EcoReto en GitHub](https://github.com/MarioDiazRamos/EcoReto)
- **Demostración local** · `http://127.0.0.1:8000/index.php`

Los resultados de este documento se reprodujeron por HTTP el 2 de diciembre en una copia temporal del commit que estaba publicado al corte. La fecha de ejecución queda registrada en la evidencia.

## 1. Objetivo de esta entrega

Comprobar el registro persistente de una evidencia, el acceso por rol y la asignación de puntos tras una aprobación.

## 2. Funcionalidades implementadas

| Historia/Issue | Qué hace | Responsable | Rama feature | PR | Estado al 26 de noviembre |
|---|---|---|---|---|---|
| [HU-02 · #2](https://github.com/MarioDiazRamos/EcoReto/issues/2) | Registro e historial persistente de participaciones | Karlo Silvestre De la cruz Flores | `feature/HU-02-participaciones` | [#14](https://github.com/MarioDiazRamos/EcoReto/pull/14) | Integrada |
| [HU-03 · #3](https://github.com/MarioDiazRamos/EcoReto/issues/3) | Moderación y permisos | Juan Rodolfo Mozqueda Lozano | `feature/hu-03-moderacion-participaciones` | [#15](https://github.com/MarioDiazRamos/EcoReto/pull/15) | Integrada |
| [HU-06 · #6](https://github.com/MarioDiazRamos/EcoReto/issues/6) | Puntos persistentes por aprobación | Juan Rodolfo Mozqueda Lozano | `feature/hu-03-moderacion-participaciones` | [#15](https://github.com/MarioDiazRamos/EcoReto/pull/15) | Integrada |
| [HU-04 · #4](https://github.com/MarioDiazRamos/EcoReto/issues/4) | Gestión de retos | Francisco Javier Zavala Martinez | `feature/retos` | [#13](https://github.com/MarioDiazRamos/EcoReto/pull/13) | El alta estaba integrada. El CRUD completo entró el 29 de noviembre mediante el [PR #19](https://github.com/MarioDiazRamos/EcoReto/pull/19) |

## 3. Instrucciones para ejecutar

1. Clona EcoReto en una carpeta temporal y selecciona `819afeb` con `git switch --detach 819afeb`.
2. Con PHP 8.x y PDO SQLite, inicia `php -S 127.0.0.1:8000 -t public` y abre el catálogo. Esa primera petición prepara la base local.
3. En otra terminal, ejecuta `php scripts/crear_usuarios_demo.php` y usa las claves generadas para `rodo_demo` y `mod_demo`.

## 4. Modelo de datos y cambios en esta revisión

La etapa aplicaba las migraciones `001` a `003`. Una participación se vincula con el reto y su autor. Moderación añade una validación y, si la evidencia se aprueba, un asiento de puntos.

[Esquema de la revisión](https://github.com/MarioDiazRamos/EcoReto/tree/819afeb/database)

## 5. Evidencia de pruebas

| ID | Acción | Resultado esperado | Resultado obtenido | Evidencia | Estado |
|---|---|---|---|---|---|
| R2-01 | Buscar `agua` | Catálogo filtrado | HTTP 200 y reto “Cada gota cuenta” | [Resultado](evidencias/revision-02/reconstruccion-819afeb.txt) | Aprobada |
| R2-02 | Registrar evidencia en un reto abierto y abrir el historial | Una participación pendiente, cero puntos | SQLite conservó el estado y el historial respondió 200 | [Resultado](evidencias/revision-02/reconstruccion-819afeb.txt) | Aprobada |
| R2-03 | Enviar otra evidencia al mismo reto desde la misma cuenta | El duplicado se rechaza | HTTP 422 y una sola fila en SQLite | [Resultado](evidencias/revision-02/reconstruccion-819afeb.txt) | Aprobada · negativa |
| R2-04 | Abrir moderación como participante | Acceso denegado | HTTP 403 | [Resultado](evidencias/revision-02/reconstruccion-819afeb.txt) | Aprobada · negativa |
| R2-05 | Aprobar la evidencia con el moderador y volver al historial | Estado aprobado y puntos persistentes | La evidencia quedó aprobada y el historial mostró 45 puntos | [Resultado](evidencias/revision-02/reconstruccion-819afeb.txt) | Aprobada |

## 6. GitHub

[Commit de integración](https://github.com/MarioDiazRamos/EcoReto/commit/819afeb) · [PR #14](https://github.com/MarioDiazRamos/EcoReto/pull/14) · [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) · [Issues](https://github.com/MarioDiazRamos/EcoReto/issues)

## 7. Problemas conocidos, pendientes y riesgos

En el corte quedaban pendientes completar el CRUD y el ranking con datos reales, y consolidar las reglas de vigencia de participaciones. El historial de GitHub conserva las fechas de esos cambios.

## 8. Participación por integrante

| Integrante | Tarea | Commit y evidencia |
|---|---|---|
| Mario Diaz Ramos | Catálogo y navegación | [Catálogo y PR #8](https://github.com/MarioDiazRamos/EcoReto/pull/8) |
| Karlo Silvestre De la cruz Flores | Registro e historial persistente | [Registro y validación](https://github.com/MarioDiazRamos/EcoReto/commit/7ff58e2) y R2-02/R2-03 |
| Juan Rodolfo Mozqueda Lozano | Moderar y puntuar | [Transacción de moderación](https://github.com/MarioDiazRamos/EcoReto/commit/7df64bd) y R2-04/R2-05 |
| Francisco Javier Zavala Martinez | Alta de retos | [Integración del alta](https://github.com/MarioDiazRamos/EcoReto/pull/13) |

## 9. Guion de demostración

Buscar un reto, registrar la evidencia como participante y abrir el historial. Repetir el registro para observar el error. Entrar como moderador, aprobar la evidencia y recargar el historial para confirmar el cambio de estado y los puntos.
