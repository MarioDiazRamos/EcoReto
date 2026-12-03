# Backlog de EcoReto

Las historias completas y sus criterios de aceptación están en [GitHub Issues](https://github.com/MarioDiazRamos/EcoReto/issues).

| Historia | Funcionalidad | Responsable | Estado |
|---|---|---|---|
| [HU-01 · #1](https://github.com/MarioDiazRamos/EcoReto/issues/1) | Catálogo, búsqueda y navegación | Mario Diaz Ramos | Integrada en `develop` mediante [PR #8](https://github.com/MarioDiazRamos/EcoReto/pull/8) |
| [HU-02 · #2](https://github.com/MarioDiazRamos/EcoReto/issues/2) | Registro y consulta persistente de participaciones | Karlo Silvestre De la cruz Flores | Integrada mediante [PR #14](https://github.com/MarioDiazRamos/EcoReto/pull/14), con validación de fechas en [PR #16](https://github.com/MarioDiazRamos/EcoReto/pull/16) |
| [HU-03 · #3](https://github.com/MarioDiazRamos/EcoReto/issues/3) | Autenticación, roles y moderación | Juan Rodolfo Mozqueda Lozano | Autenticación en [PR #11](https://github.com/MarioDiazRamos/EcoReto/pull/11); panel de revisión integrado mediante [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) |
| [HU-04 · #4](https://github.com/MarioDiazRamos/EcoReto/issues/4) | Administración de retos (CRUD) | Francisco Javier Zavala Martinez | Integrada en `develop` mediante [PR #19](https://github.com/MarioDiazRamos/EcoReto/pull/19) |
| [HU-05 · #5](https://github.com/MarioDiazRamos/EcoReto/issues/5) | Ranking y estadísticas | Mario Diaz Ramos | Integrada en `develop` mediante [PR #19](https://github.com/MarioDiazRamos/EcoReto/pull/19) |
| [HU-06 · #6](https://github.com/MarioDiazRamos/EcoReto/issues/6) | Puntos por aprobación, sin duplicaciones | Juan Rodolfo Mozqueda Lozano | Asignación transaccional integrada mediante [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) |
| [HU-07 · #7](https://github.com/MarioDiazRamos/EcoReto/issues/7) | Pruebas, instalación y entrega | Francisco Javier Zavala Martinez y equipo | Suite, instalación y matriz verificadas en `feature/final`. [PR #22](https://github.com/MarioDiazRamos/EcoReto/pull/22) abierto para revisión. Pendientes `release/1.0.0` y la etiqueta `v1.0.0` |

## Alcance de la entrega final

- CRUD de retos con validación en servidor y conservación del historial.
- Ranking por persona y grupo calculado exclusivamente con asientos de puntos aprobados.
- Estadísticas de participantes, retos activos, participaciones y puntos otorgados.
- Suite automatizada con base temporal aislada y documento de demostración.
- Arranque sin pasos manuales de base de datos: las migraciones y las semillas se aplican en la primera petición.

Los detalles de implementación y la matriz de pruebas están en [ENTREGA-FINAL.md](ENTREGA-FINAL.md).

## Calendario

| Revisión | Fecha | Entrega |
|---|---|---|
| 1 | 19/11/2026 | Pantallas iniciales, búsqueda funcional, modelo, pruebas y primer PR integrado |
| 2 | 26/11/2026 | Persistencia, CRUD, moderación, puntos, cinco pruebas y dos PR adicionales integrados |
| Final | 03/12/2026 | Ranking real, casos críticos, suite y matriz de pruebas, demostración y `release/1.0.0` |
