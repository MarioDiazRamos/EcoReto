# Propuesta de actualización visual — EcoReto v2

**Estado:** implementada el 02/12/2026. Este documento conserva la propuesta original;
el resultado y las desviaciones están al final, en la sección 8.
**Base:** la interfaz publicada en `public/` con la paleta tinta y ámbar.
**Prototipos:** `docs/evidencias/propuesta-ui/` (capturas de la propuesta, anteriores a la implementación).
**Resultado:** `docs/evidencias/revision-visual/`.

La identidad actual se sostiene: papel cálido, serif de titulares, tinta azul, ámbar escaso y
retícula de líneas finas. Lo que falta no es «más diseño», sino **jerarquía para decidir** y
**continuidad para navegar**. La propuesta no reemplaza el sistema: lo usa con más intención.

---

## 1. Diagnóstico

| # | Hallazgo | Cómo se nota hoy | Efecto |
|---|---|---|---|
| 1 | El catálogo no informa el estado del reto | Las seis entradas muestran categoría, puntos y fechas; ninguna dice «abierto» o «cerrado» | La persona entra a un reto ya cerrado y descubre el problema al final del camino |
| 2 | La acción principal ignora el estado | El detalle siempre ofrece «Registrar mi participación», incluso en un reto cerrado | Callejón sin salida: el formulario rechaza el envío después |
| 3 | No hay orden ni prioridad | El índice sigue el orden de la base de datos; no hay «cierran pronto» ni «más puntos» | Con seis retos se tolera; con veinte es inmanejable |
| 4 | Las filas no se sienten clicables | Sólo el título y «Ver reto» son enlaces; el resto del área no responde al puntero | Se pierden clics y la lectura no invita a explorar |
| 5 | Falta contexto de ubicación | Sólo hay un enlace de vuelta; en moderación → administración → editar no hay ruta visible | Orienta mal en las tres pantallas de operación |
| 6 | El menú móvil no se anuncia | La etiqueta sigue diciendo «Menú» al abrirse, no cierra con `Esc` y los objetivos miden ~40 px | Fricción táctil y de teclado en el único punto de navegación móvil |
| 7 | Las tablas anchas no se explican | En 320 px la tabla de personas se corta en «PUNT…» sin pista de desplazamiento | Parece rota aunque sea desplazable |
| 8 | Los mensajes de éxito no continúan el flujo | «Participación #12 guardada» no enlaza a esa participación ni al historial | La persona tiene que buscar el siguiente paso |
| 9 | Todas las páginas abren igual | Antetítulo + titular + entradilla en las nueve pantallas | Monotonía entre «explorar» y «operar»; el catálogo pierde protagonismo |

---

## 2. Dirección

**El catálogo como índice con urgencia.** Un solo reto destacado (el abierto que cierra antes),
estado explícito en cada fila, orden elegible y toda la fila clicable. El resto de pantallas
mantiene su composición, gana migas de pan y acciones que responden al estado real.

![Catálogo propuesto](evidencias/propuesta-ui/01_catalogo-v2.png)

![Detalle de un reto cerrado, con la acción ajustada al estado](evidencias/propuesta-ui/02_detalle-cerrado-v2.png)

![Catálogo propuesto en móvil](evidencias/propuesta-ui/03_catalogo-v2-movil.png)

---

## 3. Fases

### Fase 1 — Navegación que no engaña · impacto alto, riesgo bajo

1. **Estado del reto en el catálogo.** Etiqueta textual junto a la categoría
   (`Cerrado`, `Cierra mañana`, `Abierto`), con color de apoyo y sin depender de la píldora.
   Requiere una función pura `estadoReto(array $reto, string $hoy): string` compartida con el
   detalle, hoy duplicada en `public/reto.php`.
2. **Acción principal según estado** en `public/reto.php`:

   | Estado | Acción primaria | Nota |
   |---|---|---|
   | Abierto | Registrar mi participación | Plazo y condiciones |
   | Próximamente | Ver el catálogo (o esperar) | «Abre el 20 nov 2026» |
   | Cerrado | Ver retos abiertos | «El plazo cerró el 24 nov 2026» |

3. **Migas de pan** en detalle, moderación y administración; sustituyen al enlace suelto
   «← Todos los retos» y mantienen el filtro de categoría como enlace.
4. **Filas completas clicables** con el patrón *stretched link* (el `::after` del título cubre la
   fila; «Ver reto» queda por encima con `z-index`) y estado `:hover` / `:focus-within`. Sin
   sombras ni movimiento.
5. **Menú móvil**: etiqueta «Menú»/«Cerrar», cierre con `Esc`, devolución del foco al botón y
   objetivos de 44 px. Cambio acotado a `public/assets/app.js` y dos reglas de CSS.
6. **Continuidad de los mensajes**: cada confirmación ofrece el siguiente paso
   («Ver participación #12», «Ver en el catálogo»).

### Fase 2 — Catálogo como superficie de decisión

1. **Reto destacado**: bloque tintado a ancho completo con el reto abierto que cierra antes
   (si no hay abiertos, el cierre más reciente). Se calcula en la vista; no inventa datos.
2. **Orden** con un `select` nativo y `GET`: `cierran pronto` (por defecto), `más puntos`,
   `más recientes`. Se resuelve en PHP sobre el arreglo ya filtrado; no toca SQL.
3. **Filtros activos como chips removibles** («Agua ×», «agua ×») con enlaces que conservan el
   resto de parámetros, más «Limpiar todo».
4. **Recuento con pluralización** («1 reto» / «6 retos») y estado vacío que explica qué filtro
   sobra.

### Fase 3 — Identidad y datos

1. **Marca de categoría propia** (un SVG geométrico por categoría, dibujado por el equipo, sin
   librerías) sólo donde ayude a reconocer: catálogo y detalle. Si no aporta en una prueba con
   seis retos, se descarta.
2. **Tablas**: primera columna fija en móvil (`position: sticky`) y pista de desplazamiento
   textual o borde, sin degradados.
3. **Moderación**: filtro por reto y orden por antigüedad; el contador «N por revisar» como
   ancla a la lista.
4. **Microtipografía**: escala óptica del `h1` en detalle, medida de línea de 60–70 caracteres
   en evidencias largas.

---

## 4. Cambios por archivo y efecto en pruebas

| Cambio | Archivos | Pruebas |
|---|---|---|
| Estado en catálogo y detalle | `src/retos.php`, `public/index.php`, `public/reto.php`, `public/assets/estilos.css` | Añadir casos a `tests/retos_admin.php` o un `tests/retos_estado.php` nuevo |
| Acción según estado | `public/reto.php` | **`tests/http_smoke.py:55` exige hoy `/participar.php?id=1` en un reto cerrado**: hay que cambiar la aserción a un reto abierto y añadir una comprobación de la nota de cierre |
| Orden y destacado | `public/index.php`, `src/catalogo.php`, CSS | `http_smoke` sigue contando `<article `; añadir caso `?orden=puntos` |
| Filas clicables, migas y menú | CSS, `public/assets/app.js`, `src/vista.php` | `http_smoke` verifica `aria-expanded`; ampliar con migas y `aria-current` |
| Chips de filtros | `public/index.php`, CSS | Caso combinado `?q=agua&category=Agua` |

Ningún cambio toca autorización, CSRF, validaciones ni consultas.

---

## 5. Qué no cambiaría

- La paleta tinta y ámbar, el serif de titulares y las líneas finas: ya distinguen a EcoReto.
- Sin sombras, sin degradados, sin animaciones decorativas, sin iconos de librería.
- Sin imágenes remotas ni fuentes externas: sigue funcionando sin conexión.
- El tono de los textos y los flujos existentes.

---

## 6. Verificación prevista

- Contraste de cada par nuevo (etiquetas de estado, chips, bloque destacado) antes de capturar.
- 320, 375, 900 y 1440 px; teclado completo en el catálogo (una parada de tabulación por fila,
  no dos) y en el menú móvil.
- `bash tests/ejecutar_todas.sh` completo antes de dar por cerrada cada fase.

---

## 7. Esfuerzo estimado

| Fase | Trabajo | Estimación |
|---|---|---|
| 1 | Estado, CTA por estado, migas, filas clicables, menú, continuidad | 4–6 h |
| 2 | Destacado, orden, chips, recuento | 3–5 h |
| 3 | Marcas de categoría, tablas, moderación, tipografía | 6–10 h |

Recomendación: aprobar la fase 1 primero; es la que más mejora la navegación y la que corrige
el único callejón sin salida real.

---

## 8. Resultado de la implementación

Implementado en `public/`, `src/` y `public/assets/` sin tocar consultas, validaciones,
CSRF ni permisos.

**Fase 1**

- `estadoReto()`, `diasHasta()`, `estadoVisible()`, `ordenarRetos()`, `retoDestacado()` y
  `ordenCatalogo()` en `src/catalogo.php`, con 22 comprobaciones en `tests/retos_estado.php`.
- Estado textual por reto en el catálogo («Cierra mañana», «Abierto», «Cerrado»).
- Detalle con migas, nota de plazo y acción principal según estado; el enlace al formulario
  sólo aparece si el reto está abierto.
- Fila completa clicable (enlace estirado) con una sola parada de tabulación; el reclamo
  «Ver reto» pasó a ser decorativo y accesible por la fila.
- Menú móvil con «Menú»/«Cerrar», cierre con `Esc`, retorno del foco y objetivos de 44 px.
- Confirmaciones con siguiente paso: «Ver esta participación» y «Ver el catálogo».

**Fase 2**

- Reto destacado con el abierto que cierra antes, sólo en el catálogo sin filtros.
- Orden por cierre, puntos o recientes mediante enlaces `GET` (sin JavaScript).
- Filtros activos como chips removibles y recuento pluralizado; estado vacío contextual.
- Se retiró el texto técnico «Catálogo persistente en SQLite» de la cabecera del índice.

**Fase 3**

- Tablas: la posición se integra en la celda del nombre, la primera columna queda fija en
  pantallas estrechas y la de personas pasa de cinco a cuatro columnas, sin desplazamiento
  horizontal a 320 px.
- Moderación: filtro por reto con recuentos, alternancia antiguas/recientes y contador
  «N de M por revisar» cuando hay filtro activo.
- Medida de lectura en `ch` (60–68 caracteres) y escala óptica del `h1` del detalle.

**Desviaciones respecto de la propuesta**

| Propuesta | Resultado | Motivo |
|---|---|---|
| Marca SVG por categoría | Descartada | Probada en catálogo y detalle: a 12–14 px no aportaba reconocimiento y añadía ruido. La categoría ya se lee como etiqueta |
| Migas en moderación | Sólo detalle y administración | Moderación es la raíz del área de operación; una miga de un solo nivel no informa |
| Contador «por revisar» como ancla | Contador informativo | Enlazarlo a su propia lista no aportaba navegación |
| Columna «Pos.» independiente | Integrada en el nombre | Menos columnas, cabe a 320 px y permite fijar la primera columna |

**Pruebas**

- `tests/retos_estado.php` (nuevo): límites de fecha, menciones, orden y destacado.
- `tests/http_smoke.py`: 57 comprobaciones (antes 41), incluida la acción del detalle según
  el plazo, el orden y los filtros removibles.
- `bash tests/ejecutar_todas.sh` completo en verde.
