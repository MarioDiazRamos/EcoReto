# Backlog de EcoReto

Las historias completas y sus criterios de aceptación están en [GitHub Issues](https://github.com/MarioDiazRamos/EcoReto/issues).

| Historia | Funcionalidad | Responsable | Estado |
|---|---|---|---|
| [HU-01 · #1](https://github.com/MarioDiazRamos/EcoReto/issues/1) | Catálogo, búsqueda y navegación | Mario Diaz Ramos | Integrada en `develop` mediante [PR #8](https://github.com/MarioDiazRamos/EcoReto/pull/8) |
| [HU-02 · #2](https://github.com/MarioDiazRamos/EcoReto/issues/2) | Registro y consulta persistente de participaciones | Karlo Silvestre De la cruz Flores | Integrada en `develop` mediante [PR #18](https://github.com/MarioDiazRamos/EcoReto/pull/18) |
| [HU-03 · #3](https://github.com/MarioDiazRamos/EcoReto/issues/3) | Autenticación, roles y moderación | Juan Rodolfo Mozqueda Lozano | Autenticación en [PR #11](https://github.com/MarioDiazRamos/EcoReto/pull/11); panel de revisión integrado mediante [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) |
| [HU-04 · #4](https://github.com/MarioDiazRamos/EcoReto/issues/4) | Administración de retos (CRUD) | Francisco Javier Zavala Martinez | Implementada y probada: alta, edición, activación, desactivación y borrado protegido; lista para PR |
| [HU-05 · #5](https://github.com/MarioDiazRamos/EcoReto/issues/5) | Ranking y estadísticas | Mario Diaz Ramos | Implementada y probada con datos reales, empates y desglose por persona y grupo; lista para PR |
| [HU-06 · #6](https://github.com/MarioDiazRamos/EcoReto/issues/6) | Puntos por aprobación, sin duplicaciones | Juan Rodolfo Mozqueda Lozano | Asignación transaccional integrada mediante [PR #15](https://github.com/MarioDiazRamos/EcoReto/pull/15) |
| [HU-07 · #7](https://github.com/MarioDiazRamos/EcoReto/issues/7) | Pruebas, instalación y entrega | Francisco Javier Zavala Martinez; equipo completo | Completa en el árbol de trabajo: 10 archivos de prueba, instalación reproducible y documentación final; pendiente de PR y etiqueta `release/1.0.0` |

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
| Final | 03/12/2026 | Ranking real, casos críticos, diez archivos de prueba, demostración y `release/1.0.0` |
