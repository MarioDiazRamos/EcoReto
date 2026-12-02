# Guía de estilo visual para EcoReto

## Propósito

Esta guía propone cómo darle a EcoReto una identidad más propia, legible y coherente sin depender de frameworks ni servicios externos. La meta no es demostrar si una interfaz fue hecha con IA —eso no se puede resolver sólo con su apariencia—, sino evitar que parezca una plantilla genérica: cada decisión visual debe responder al propósito del producto, a su contenido y a las personas que lo usan.

Es una guía de diseño e implementación, no una modificación de las pantallas actuales. Las propuestas deben preservar los flujos, textos, permisos y datos existentes.

## Diagnóstico del estado actual

- La base visual ya tiene una dirección aprovechable: verde oscuro, acento lima, fondo claro, tipografía sans serif, catálogo de retos y lenguaje cercano. La captura del catálogo en [evidencias/revision-final/01_catalogo.png](evidencias/revision-final/01_catalogo.png) muestra una jerarquía clara y una presentación legible.
- La interfaz reutiliza muchas tarjetas blancas con borde, esquinas grandes y etiquetas en forma de píldora. Si se aplica el mismo patrón a cada bloque, las páginas se vuelven intercambiables y la interfaz pierde énfasis.
- La cabecera común y el pie están en [../src/vista.php](../src/vista.php); las páginas construyen sus propias composiciones y utilidades directamente en el HTML, por ejemplo [../public/index.php](../public/index.php), [../public/ranking.php](../public/ranking.php) y [../public/admin_retos.php](../public/admin_retos.php). Esto hace que ajustes de espaciado, campos y botones puedan divergir.
- La hoja de estilos no es local: [../src/vista.php](../src/vista.php) carga Tailwind desde un CDN y DM Sans desde Google Fonts. El [README](../README.md) también los declara como tecnologías y requiere conexión a internet para presentar el estilo completo. Eso contradice la restricción de no usar frameworks externos y vuelve el aspecto dependiente de terceros.
- Las páginas de acceso denegado en [../public/moderacion.php](../public/moderacion.php) y [../public/admin_retos.php](../public/admin_retos.php) usan HTML y estilos en línea separados de la cabecera habitual. La guía visual debe contemplar también esos errores, no sólo el catálogo.
- [bocetos.svg](bocetos.svg) registra una primera exploración del producto, pero sus propios textos indican que no representa los flujos persistentes actuales. Es una referencia de intención, no una especificación visual vigente.

## Dirección de diseño recomendada

### Una idea central: acciones locales y concretas

Hacer que EcoReto se sienta como una herramienta comunitaria para participar en retos reales, no como un panel de métricas intercambiable. Priorizar títulos concretos, fechas comprensibles, instrucciones claras y el estado real de cada participación.

Para introducir carácter sin decorar por decorar:

- Usar una voz directa y cálida en las instrucciones y estados. Explicar qué puede hacer la persona ahora y qué ocurrirá después.
- Dar más presencia a los nombres, descripciones e instrucciones de los retos que a los contenedores que los rodean.
- Incorporar ilustraciones sencillas o fotografías propias relacionadas con acciones concretas sólo donde ayuden a reconocer un reto o categoría. Preferir recursos creados por el equipo o con licencia comprobada; optimizarlos y guardarlos en el repositorio. No usar imágenes de relleno, URLs de imágenes remotas ni iconos de una librería externa.
- Si no hay recursos propios, usar tipografía, composición, líneas, numeración y una paleta consistente como identidad. No inventar métricas, testimonios, insignias ni impactos que el sistema no registra.
- Reservar el acento lima para pocos puntos de atención, como una acción principal o un detalle de marca. El color no debe sustituir los rótulos ni comunicar por sí solo un estado.

### Evitar la apariencia de plantilla

- No hacer que cada sección sea una tarjeta. Mantener fondos y bordes para grupos que realmente necesiten separarse, como un formulario o una acción de moderación. Usar espacios, títulos, reglas finas o fondos alternos para el resto.
- Reducir la repetición automática de esquinas muy redondeadas, sombras, etiquetas cápsula y botones visualmente idénticos. Elegir un radio y un tratamiento por tipo de componente y reservar las excepciones para un propósito claro.
- Evitar gradientes, efectos de vidrio, animaciones, iconos y decoración agregados únicamente para que la página parezca más “moderna”.
- Variar la composición según la tarea. El catálogo invita a explorar; el detalle prioriza un reto y su acción principal; el historial facilita comparar estados; la moderación y administración priorizan revisar y operar con precisión.
- Usar estados vacíos y mensajes con el contexto real de cada flujo. Por ejemplo, explicar cómo encontrar un reto o qué significa “pendiente”, en lugar de repetir el mismo bloque genérico en toda la aplicación.

## Sistema visual mínimo

Antes de rediseñar páginas por separado, acordar tokens CSS en un único archivo local, por ejemplo `public/assets/estilos.css`. Los valores siguientes son un punto de partida inspirado en la paleta actual; deben revisarse en pantalla y comprobarse por contraste antes de adoptarlos.

```css
:root {
  color-scheme: light;
  --color-fondo: #f7f7f3;
  --color-superficie: #ffffff;
  --color-texto: #202820;
  --color-texto-secundario: #59645d;
  --color-marca: #075b46;
  --color-marca-oscuro: #073a30;
  --color-acento: #d6e88a;
  --color-borde: #d9ded8;
  --color-error: #9c2f2f;
  --ancho-contenido: 72rem;
  --radio-control: 0.5rem;
  --radio-panel: 0.875rem;
  --espacio-1: 0.25rem;
  --espacio-2: 0.5rem;
  --espacio-3: 0.75rem;
  --espacio-4: 1rem;
  --espacio-6: 1.5rem;
  --espacio-8: 2rem;
}
```

Recomendaciones para completar el sistema:

- **Color:** definir roles semánticos, no nombres ligados a una página. Mantener suficiente contraste entre texto, fondo, borde, enlace y foco. Usar mensajes de éxito, advertencia y error con texto y una señal visual, no sólo con color.
- **Tipografía:** comenzar con fuentes del sistema para no descargar recursos externos. Una pila como `system-ui, -apple-system, "Segoe UI", sans-serif` funciona sin CDN. Usar pocos tamaños y pesos; reservar el tamaño mayor para el título principal, no para cada sección.
- **Lectura:** controlar la longitud de línea de párrafos y descripciones. Fechas e instrucciones deben ser fáciles de encontrar y no quedar como microtexto de bajo contraste.
- **Espaciado y contenedores:** emplear una escala común y un ancho máximo compartido. En móvil, reducir columnas antes que reducir el texto o apretar los controles.
- **Bordes y elevación:** preferir bordes sutiles y separación por espacio. Introducir sombras sólo si resuelven una jerarquía concreta.
- **Iconografía:** usar texto, símbolos simples o SVG propios en línea/archivos locales. Acompañar los símbolos funcionales con nombre accesible; no usar emojis como iconos de interfaz.

## Guía por pantalla

| Pantalla | Prioridad visual | Recomendación |
|---|---|---|
| Catálogo (`public/index.php`) | Descubrir un reto | Conservar el encabezado editorial y los filtros. Hacer que categoría, puntos y plazo se lean como datos secundarios; dar espacio al título y a una descripción de longitud limitada. Evitar que las seis tarjetas compitan con el encabezado. Probar si una imagen local por categoría aporta valor antes de añadirla. |
| Detalle (`public/reto.php`) | Entender y participar | Presentar título, estado y explicación del reto en orden claro. Agrupar fechas y puntos en un bloque compacto; destacar una sola acción primaria. El estado “Abierto”, “Próximamente” o “Cerrado” debe incluir texto visible y un tratamiento accesible. |
| Participación (`public/participar.php`) | Completar el formulario | Mantener una columna de lectura cómoda, etiquetas persistentes, instrucciones junto al campo y errores cerca del control implicado. Aclarar el límite de caracteres y el resultado del envío antes de guardar. Diferenciar éxito, error y acceso requerido con texto además de color. |
| Mis participaciones (`public/pendiente.php`) | Seguir el estado | Facilitar la comparación de estado, fecha, puntos y motivo. Mantener la evidencia legible y permitir que textos largos se ajusten sin desbordar. Los estados deben tener nombre y significado, no depender sólo de una píldora de color. |
| Ranking (`public/ranking.php`) | Comparar resultados | Conservar las tablas semánticas para datos tabulares. Alinear números a la derecha, mantener encabezados visibles y evitar convertir cada fila/celda en una tarjeta. En pantallas estrechas, permitir desplazamiento horizontal de la tabla sin romper el resto del diseño. |
| Moderación (`public/moderacion.php`) | Revisar con cuidado | Separar claramente la evidencia de los controles de decisión. Agrupar aprobación y rechazo, diferenciar visualmente la acción destructiva y hacer legible el motivo opcional. Mostrar cuántas participaciones requieren revisión sin inventar indicadores adicionales. |
| Administración (`public/admin_retos.php`) | Crear y mantener retos | Dar al formulario de creación una jerarquía independiente de la lista. Facilitar la lectura de fecha, categoría, actividad e historial en cada reto. Mantener confirmaciones y restricciones de borrado explícitas; no esconder operaciones importantes en iconos solos. |
| Acceso denegado y errores | Recuperarse | Usar el mismo lenguaje, anchura, tipografía y navegación del resto de EcoReto. Explicar el motivo y ofrecer un siguiente paso seguro. Evitar páginas de error aisladas con otro estilo. |

## Implementación sin frameworks externos

1. **Crear una hoja CSS propia y enlazarla desde la vista común.** Centralizar ahí variables, tipografía, ancho de página, enlaces, botones, campos, mensajes, tablas y puntos de quiebre. Los nombres de clase deben describir componentes o intención (`.boton-principal`, `.mensaje-error`, `.tarjeta-reto`), no imitar utilidades de un framework.
2. **Migrar por componentes compartidos.** Empezar por cabecera y pie en `src/vista.php`; después enlaces y botones, campos y mensajes; por último, las composiciones específicas de cada página. Retirar el CDN de Tailwind y Google Fonts al reemplazar todas sus clases y cargas. No dejar estilos remotos como respaldo.
3. **Mantener PHP como está para los datos y flujos.** El CSS no debe alterar autorización, CSRF, validación, consultas, textos escapados ni destinos de los formularios. Mantener HTML semántico y clases como capa de presentación.
4. **Resolver los estados interactivos con CSS nativo cuando sea suficiente.** Usar pseudoclases `:hover`, `:focus-visible`, `:disabled` y atributos semánticos existentes. Conservar JavaScript nativo de `public/assets/app.js` para el menú móvil; no incorporar un framework para animaciones o componentes.
5. **Servir los recursos desde el proyecto.** No usar CDN, fuentes remotas, icon kits, paquetes de estilos ni frameworks externos. Las fuentes del sistema, CSS, JavaScript y SVG propios no requieren una dependencia de interfaz externa.
6. **Compartir patrones, no forzar uniformidad.** Un botón de formulario y un enlace de navegación pueden pertenecer a la misma familia sin ser idénticos. Diferenciar apariencia sólo cuando ayude a comprender importancia, estado o consecuencia.

### Esqueleto de estilos base

Este ejemplo ilustra la dirección técnica; no es una hoja completa ni obliga a adoptar exactamente estos valores:

```css
* {
  box-sizing: border-box;
}

body {
  margin: 0;
  background: var(--color-fondo);
  color: var(--color-texto);
  font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
  line-height: 1.5;
}

a {
  color: var(--color-marca);
  text-underline-offset: 0.18em;
}

:focus-visible {
  outline: 3px solid var(--color-marca);
  outline-offset: 3px;
}

.contenedor {
  width: min(100% - 2rem, var(--ancho-contenido));
  margin-inline: auto;
}

@media (max-width: 42rem) {
  .contenedor {
    width: min(100% - 1.25rem, var(--ancho-contenido));
  }
}
```

## Accesibilidad y adaptación

- Mantener un solo `h1` descriptivo por página y una secuencia de encabezados que refleje la estructura.
- Conservar etiquetas asociadas a sus campos, texto alternativo cuando una imagen transmita información y texto accesible para iconos funcionales.
- Asegurar que teclado, enlace para saltar al contenido, foco visible, menú móvil, avisos de error y acciones deshabilitadas sigan siendo utilizables.
- Comprobar contraste con herramientas de navegador o una calculadora WCAG; no asumir que dos colores se distinguen porque se ven diferentes en una captura.
- Revisar a 320–375 px, anchura intermedia y escritorio. Confirmar que no haya desbordamiento, controles demasiado estrechos, texto cortado ni tablas inutilizables.
- Respetar `prefers-reduced-motion` si se añade movimiento; el movimiento decorativo no es un requisito de identidad.

## Orden de trabajo sugerido

### Fase 1: definir

- Acordar la dirección de diseño, los roles de color y las reglas de tipografía.
- Seleccionar las pantallas y los estados que se usarán para comparar antes/después: catálogo, detalle, formulario con error y éxito, historial vacío y poblado, ranking, moderación y administración.
- Guardar capturas comparables con los mismos datos, ancho de ventana y estado de sesión. Las capturas actuales en `docs/evidencias/revision-final/` sirven como referencia inicial.

### Fase 2: establecer los fundamentos

- Añadir CSS local con tokens y estilos base, sin CDN ni fuentes remotas.
- Rehacer primero cabecera, pie y controles compartidos.
- Confirmar que la página conserva un estilo reconocible y legible incluso sin acceso a internet.

### Fase 3: migrar los flujos

- Pasar las páginas del catálogo a administración en pequeños grupos, retirando las clases antiguas a medida que se sustituyen.
- Reutilizar patrones con clases propias, sin trasladar la lógica de negocio desde PHP a CSS o JavaScript.
- Unificar las páginas de error y los mensajes de estado con la vista común.

### Fase 4: revisar y cerrar

- Ejecutar la suite existente: `bash tests/ejecutar_todas.sh`.
- Hacer una revisión visual manual de páginas y estados, en móvil y escritorio, con los mismos datos de las capturas de referencia.
- Probar tabulación por teclado, foco, menú móvil, mensajes de error, formularios, tablas y carga sin conexión.
- Actualizar `README.md` cuando la migración se implemente: eliminar Tailwind/Google Fonts de tecnologías y quitar la dependencia de internet para el estilo. Esta guía no cambia por sí sola el comportamiento actual del repositorio.

## Lista de comprobación visual

- [ ] Se puede reconocer EcoReto sin depender sólo del nombre o del color verde.
- [ ] Cada pantalla tiene una prioridad y una acción principal comprensibles.
- [ ] Hay suficiente variedad de composición sin romper la coherencia entre páginas.
- [ ] Tarjetas, bordes, radios, etiquetas y sombras se usan con intención, no por defecto.
- [ ] El contenido real tiene más importancia que adornos, métricas o ilustraciones genéricas.
- [ ] Fuentes, estilos, scripts e iconos no necesitan CDNs ni frameworks externos.
- [ ] Estados y formularios son claros con ratón, teclado y lector de pantalla.
- [ ] Las páginas funcionan a 320 px y no dependen de animaciones ni de imágenes remotas.
- [ ] Los cambios visuales no modifican flujos, validaciones, permisos ni seguridad.
- [ ] La suite existente sigue pasando después de la implementación.
