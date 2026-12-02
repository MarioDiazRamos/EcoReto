# Revisión visual de la migración

Capturas de la interfaz después de sustituir Tailwind y Google Fonts por la hoja local
`public/assets/estilos.css`. Sirven para comparar con `docs/evidencias/revision-final/`,
que registra el estado anterior.

La paleta vigente es **tinta y ámbar**: fondo papel `#f5f2ea`, marca azul tinta `#1c3f5e`
y acento ámbar `#e2b455`. Reemplaza a la primera propuesta verde/lima: estas capturas se
volvieron a tomar con la paleta definitiva, así que documentan una sola dirección visual.

## Cómo se obtuvieron

- Servidor `php -S 127.0.0.1:8123 -t public` con una base SQLite temporal (`ECORETO_DB`)
  y las cuentas de `php scripts/crear_usuarios_demo.php`.
- Datos de demostración: los seis retos semilla, una participación pendiente de
  `rodo_demo` en «Cuida un espacio verde» y sesión de `mod_demo` para moderación y
  administración.
- Chrome sin interfaz, factor de escala 1, sin barras de desplazamiento.
  Escritorio: 1440 px de ancho. Móvil: 375 px.
- La página `/assets/estilos.css` es la misma que se sirve en el proyecto; las capturas
  se tomaron con el HTML real de cada ruta, no con maquetas.

## Qué revisar

| Archivo | Pantalla | Puntos de atención |
|---|---|---|
| `01_catalogo.png` | Catálogo | Encabezado editorial, filtros como bloque con reglas y retos en columnas separadas por líneas finas, sin tarjetas repetidas |
| `02_detalle.png` | Detalle del reto | Estado con texto y punto de color, una sola acción principal y fechas legibles en un bloque compacto |
| `03_ranking.png` | Ranking | Cifras en tira con divisores, tablas semánticas, números a la derecha |
| `04_historial.png` | Mis participaciones | Leyenda de estados, evidencia legible y comparación de puntos y motivo |
| `05_moderacion.png` | Moderación | Evidencia separada de la decisión, rechazo diferenciado del aprobado |
| `06_admin_retos.png` | Administración | Formulario con ancho de lectura propio y lista con fechas, categoría y uso |
| `07_participar.png` | Participación guardada | Confirmación con texto, no sólo color |
| `08_acceso_denegado.png` | Acceso denegado | Mismo encabezado, tipografía y navegación que el resto del sitio |
| `11_detalle_cerrado.png` | Detalle cerrado | La acción principal cambia a «Ver retos abiertos»; el plazo se explica una sola vez |
| `12_catalogo_busqueda.png` | Búsqueda | Filtro activo como chip removible y recuento con el resultado |
| `09_movil_catalogo.png` | Catálogo en 375 px | Una columna, sin desbordamiento ni texto cortado |
| `10_movil_moderacion.png` | Moderación en 375 px | Evidencia y decisión apiladas, botones a ancho completo |

## Comprobaciones realizadas

- Carga completa con la red externa bloqueada (sólo `127.0.0.1` permitido): el estilo
  se mantiene porque no hay CDN, fuentes remotas ni iconos de librerías.
- Anchos revisados: 320, 375, 900 y 1440 px. Sin desbordamiento de página; en 320 px la
  tabla de personas se desplaza dentro de su contenedor, como indica la guía.
- Contraste calculado para los pares texto/fondo utilizados; el valor menor es 4,72:1
  (texto tenue sobre el fondo papel) y los controles usan un borde de 3,55:1 sobre el
  fondo y 3,91:1 sobre blanco. Los rótulos de estado van de 6,65:1 a 9,34:1.
- `bash tests/ejecutar_todas.sh` pasa completo: 113 comprobaciones PHP y 57 HTTP.
- Revisión de la actualización v2 (estado por reto, orden, migas, filas clicables, menú móvil
  y tablas): capturas tomadas con la misma base de demostración y los mismos anchos.
