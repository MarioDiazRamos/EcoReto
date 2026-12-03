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
    echo <<<'HTML'
    <nav class="mb-6 text-sm text-suave [&_a]:underline [&_a]:underline-offset-4" aria-label="Ruta de navegación">
    <ol class="flex flex-wrap gap-2 [&_li+li]:before:mr-2 [&_li+li]:before:content-['/']">
    HTML;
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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&amp;family=Fraunces:wght@600;700&amp;display=swap">
<link rel="stylesheet" href="/assets/tailwind.css">
<script src="/assets/app.js" defer></script>
</head>
<body>
<a class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-20 focus:rounded-lg focus:bg-white focus:p-3" href="#contenido">Saltar al contenido</a>
<header class="border-b border-borde">
<div class="mx-auto w-full max-w-6xl px-4 sm:px-6 flex min-h-18 items-center justify-between gap-4">
<a class="inline-flex items-center gap-2 font-display text-xl font-semibold" href="/index.php">
<svg class="size-8 shrink-0" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
<path class="fill-tinta" d="M4 28C4 14 13 4 28 4c0 15-10 24-24 24Z"/>
<path class="stroke-acento" d="M7 25C11 18 16 13.5 22 9.5" fill="none" stroke-width="1.8" stroke-linecap="round"/>
</svg>
<span>EcoReto</span>
</a>
<nav class="hidden items-center gap-5 lg:flex" aria-label="Principal">
<?php foreach ($enlaces as $clave => [$url, $etiqueta]): ?>
<a class="border-b-2 border-transparent py-1 text-sm font-semibold hover:border-marca aria-[current=page]:border-marca" href="<?= $url ?>"<?= $seccion === $clave ? ' aria-current="page"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
<a class="boton boton--secundario" href="/login.php"<?= $seccion === 'cuenta' ? ' aria-current="page"' : '' ?>><?= $autenticado ? 'Mi cuenta' : 'Ingresar' ?></a>
</nav>
<button id="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" class="boton boton--secundario lg:hidden">Menú</button>
</div>
<nav id="mobile-menu" aria-label="Principal móvil" class="grid gap-1 pb-4 lg:hidden [&>a]:rounded-md [&>a]:px-3 [&>a]:py-3 [&>a]:text-sm [&>a]:font-semibold [&>a:hover]:bg-niebla [&>a[aria-current=page]]:bg-niebla mx-auto w-full max-w-6xl px-4 sm:px-6" hidden>
<?php foreach ($enlaces as $clave => [$url, $etiqueta]): ?>
<a href="<?= $url ?>"<?= $seccion === $clave ? ' aria-current="page"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
<a href="/login.php"<?= $seccion === 'cuenta' ? ' aria-current="page"' : '' ?>><?= $autenticado ? 'Mi cuenta' : 'Ingresar' ?></a>
</nav>
</header>
<main id="contenido" class="grow py-8 md:py-12" tabindex="-1">
<div class="mx-auto w-full max-w-6xl px-4 sm:px-6">
<?php
}

function pie(): void
{
?>
</div>
</main>
<footer class="border-t border-borde">
<div class="mx-auto w-full max-w-6xl px-4 sm:px-6 flex flex-wrap justify-between gap-3 py-6 text-sm text-suave">
<span class="font-display text-base text-tinta">Pequeñas acciones. Un cambio compartido.</span>
<span>EcoReto · Proyecto académico</span>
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
    echo '<section class="mx-auto grid max-w-xl justify-items-start gap-4 py-8">'
        . '<p class="border-b-2 border-acento pb-1 font-display text-4xl text-marca">' . $codigo . '</p>'
        . '<h1>Solicitud no disponible</h1>'
        . '<p class="max-w-prose leading-relaxed text-suave">' . escapar($mensaje) . '</p>'
        . '<div class="flex flex-wrap items-center gap-3 mt-2">'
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
    echo '<section class="mx-auto grid max-w-xl justify-items-start gap-4 py-8">'
        . '<p class="border-b-2 border-acento pb-1 font-display text-4xl text-marca">403</p>'
        . '<h1>Acceso denegado</h1>'
        . '<p class="max-w-prose leading-relaxed text-suave">' . escapar($detalle) . '</p>'
        . '<div class="flex flex-wrap items-center gap-3 mt-2">'
        . '<a class="boton boton--principal" href="/index.php">Volver al catálogo</a>'
        . '<a class="boton boton--secundario" href="/login.php">Ingresar con otra cuenta</a>'
        . '</div></section>';
    pie();
    exit;
}
