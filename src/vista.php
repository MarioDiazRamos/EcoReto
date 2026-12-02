<?php
declare(strict_types=1);
namespace EcoReto;
require_once __DIR__ . '/catalogo.php';
require_once __DIR__ . '/sesion.php';

/**
 * Convierte una fecha ISO (Y-m-d) en una forma legible para la interfaz.
 * El marcado conserva siempre el valor ISO dentro de <time datetime="…">.
 */
function fechaLegible(string $iso): string
{
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $iso, $partes) !== 1) {
        return $iso;
    }

    $mes = (int) $partes[2];
    if ($mes < 1 || $mes > 12) {
        return $iso;
    }

    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun',
        'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    return (int) $partes[3] . ' ' . $meses[$mes - 1] . ' ' . $partes[1];
}

/**
 * Estado del reto con los textos que se muestran en pantalla.
 * `mencion` es la forma corta para el índice; `detalle` la frase completa.
 *
 * @return array{clave:string, etiqueta:string, mencion:string, detalle:string, urgente:bool}
 */
function estadoVisible(array $reto, ?string $hoy = null): array
{
    $hoy ??= hoyLocal();
    $clave = estadoReto($reto, $hoy);
    $apertura = fechaLegible($reto['inicio']);
    $cierre = fechaLegible($reto['fin']);

    if ($clave === 'proximo') {
        return [
            'clave' => 'proximo',
            'etiqueta' => 'Próximamente',
            'mencion' => 'Abre el ' . $apertura,
            'detalle' => 'El reto abre el ' . $apertura . '.',
            'urgente' => false,
        ];
    }

    if ($clave === 'cerrado') {
        return [
            'clave' => 'cerrado',
            'etiqueta' => 'Cerrado',
            'mencion' => 'Cerró el ' . $cierre,
            'detalle' => 'El plazo cerró el ' . $cierre . '.',
            'urgente' => false,
        ];
    }

    $dias = diasHasta($reto['fin'], $hoy);
    $mencion = match (true) {
        $dias === 0 => 'Cierra hoy',
        $dias === 1 => 'Cierra mañana',
        $dias <= 7 => 'Cierra en ' . $dias . ' días',
        default => 'Abierto hasta el ' . $cierre,
    };

    return [
        'clave' => 'abierto',
        'etiqueta' => 'Abierto',
        'mencion' => $mencion,
        'detalle' => 'Puedes registrar tu evidencia hasta el ' . $cierre . '.',
        'urgente' => $dias <= 7,
    ];
}

/** Ruta de navegación: lista de [etiqueta, url]; el último elemento no lleva enlace. */
function migas(array $ruta): void
{
    if ($ruta === []) {
        return;
    }

    $ultimo = count($ruta) - 1;
    echo '<nav class="migas" aria-label="Ruta de navegación"><ol>';
    foreach ($ruta as $indice => [$etiqueta, $url]) {
        if ($indice === $ultimo || $url === null) {
            echo '<li aria-current="page">' . escapar($etiqueta) . '</li>';
        } else {
            echo '<li><a href="' . escapar($url) . '">' . escapar($etiqueta) . '</a></li>';
        }
    }
    echo '</ol></nav>';
}

function cabecera(string $titulo, string $seccion): void
{
    iniciarSesion();

    $cuenta = $_SESSION['cuenta'] ?? null;
    $autenticado = is_array($cuenta) && isset($cuenta['usuario']);
    $esModerador = $autenticado && ($cuenta['rol'] ?? '') === 'moderador';

    $enlaces = [
        'retos' => ['/index.php', 'Retos'],
        'ranking' => ['/ranking.php', 'Ranking'],
        'participar' => ['/participar.php', 'Participar'],
        'pendiente' => ['/pendiente.php', 'Mis participaciones'],
    ];
    if ($esModerador) {
        $enlaces['moderacion'] = ['/moderacion.php', 'Moderación'];
    }
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= escapar($titulo) ?> · EcoReto</title>
<meta name="description" content="Retos ecológicos para transformar hábitos en acciones compartidas.">
<meta name="theme-color" content="#12293d">
<link rel="stylesheet" href="/assets/estilos.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
<header class="cabecera">
<div class="contenedor cabecera__interior">
<a class="marca" href="/index.php">
<svg class="marca__icono" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
<path class="marca__hoja" d="M4 28C4 14 13 4 28 4c0 15-10 24-24 24Z"/>
<path class="marca__vena" d="M7 25C11 18 16 13.5 22 9.5" fill="none" stroke-width="1.8" stroke-linecap="round"/>
</svg>
<span>EcoReto</span>
</a>
<nav class="nav-principal" aria-label="Principal">
<?php foreach ($enlaces as $clave => [$url, $etiqueta]): ?>
<a class="nav-principal__enlace" href="<?= $url ?>"<?= $seccion === $clave ? ' aria-current="page"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
<a class="boton boton--secundario" href="/login.php"<?= $seccion === 'cuenta' ? ' aria-current="page"' : '' ?>><?= $autenticado ? 'Mi cuenta' : 'Ingresar' ?></a>
</nav>
<button id="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" class="boton-menu">Menú</button>
</div>
<nav id="mobile-menu" aria-label="Principal móvil" class="nav-movil contenedor" hidden>
<?php foreach ($enlaces as $clave => [$url, $etiqueta]): ?>
<a href="<?= $url ?>"<?= $seccion === $clave ? ' aria-current="page"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
<a href="/login.php"<?= $seccion === 'cuenta' ? ' aria-current="page"' : '' ?>><?= $autenticado ? 'Mi cuenta' : 'Ingresar' ?></a>
</nav>
</header>
<main id="contenido" class="contenido" tabindex="-1">
<div class="contenedor">
<?php
}

function pie(): void
{
?>
</div>
</main>
<footer class="pie">
<div class="contenedor pie__interior">
<span class="pie__lema">Pequeñas acciones. Un cambio compartido.</span>
<span>EcoReto · Demo académica · Noviembre 2026</span>
</div>
</footer>
</body>
</html>
<?php
}

function errorPagina(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    cabecera('Solicitud no disponible', 'retos');
    echo '<section class="solicitud">'
        . '<p class="solicitud__codigo">' . $codigo . '</p>'
        . '<h1>Solicitud no disponible</h1>'
        . '<p class="solicitud__detalle">' . escapar($mensaje) . '</p>'
        . '<div class="acciones solicitud__acciones">'
        . '<a class="boton boton--principal" href="/index.php">Volver al catálogo</a>'
        . '<a class="boton boton--secundario" href="/ranking.php">Ver el ranking</a>'
        . '</div></section>';
    pie();
    exit;
}

/**
 * Respuesta común para permisos insuficientes: mismo lenguaje, navegación
 * y anchura que el resto del sitio en lugar de un HTML aislado.
 */
function accesoDenegado(string $detalle): void
{
    http_response_code(403);
    cabecera('Acceso denegado', 'retos');
    echo '<section class="solicitud">'
        . '<p class="solicitud__codigo">403</p>'
        . '<h1>Acceso denegado</h1>'
        . '<p class="solicitud__detalle">' . escapar($detalle) . '</p>'
        . '<div class="acciones solicitud__acciones">'
        . '<a class="boton boton--principal" href="/index.php">Volver al catálogo</a>'
        . '<a class="boton boton--secundario" href="/login.php">Ingresar con otra cuenta</a>'
        . '</div></section>';
    pie();
    exit;
}
