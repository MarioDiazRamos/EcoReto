<?php
declare(strict_types=1);

// Funciones puras: no tocan la base de datos ni la sesión.
require dirname(__DIR__) . '/src/vista.php';

use function EcoReto\{estadoReto, diasHasta, estadoVisible, ordenarRetos, ordenCatalogo, retoDestacado};

$count = 0;
function verificar(bool $valor, string $nombre): void
{
    global $count;
    if (!$valor) {
        throw new RuntimeException('FALLO: ' . $nombre);
    }
    ++$count;
    echo 'OK: ' . $nombre . PHP_EOL;
}

$reto = [
    'id' => 1,
    'titulo' => 'Reto de prueba',
    'categoria' => 'Agua',
    'puntos' => 10,
    'inicio' => '2026-11-10',
    'fin' => '2026-11-20',
];

verificar(estadoReto($reto, '2026-11-09') === 'proximo', 'Un día antes del inicio es próximo');
verificar(estadoReto($reto, '2026-11-10') === 'abierto', 'El primer día cuenta como abierto');
verificar(estadoReto($reto, '2026-11-20') === 'abierto', 'El último día cuenta como abierto');
verificar(estadoReto($reto, '2026-11-21') === 'cerrado', 'El día siguiente al cierre está cerrado');

verificar(diasHasta('2026-11-20', '2026-11-20') === 0, 'El mismo día son cero días');
verificar(diasHasta('2026-11-20', '2026-11-18') === 2, 'Cuenta dos días por delante');
verificar(diasHasta('2026-11-18', '2026-11-20') === -2, 'Devuelve negativo hacia el pasado');

$ultimo = estadoVisible($reto, '2026-11-20');
verificar(
    $ultimo['clave'] === 'abierto' && $ultimo['mencion'] === 'Cierra hoy' && $ultimo['urgente'] === true,
    'El último día avisa «Cierra hoy»'
);

$manana = estadoVisible($reto, '2026-11-19');
verificar($manana['mencion'] === 'Cierra mañana' && $manana['urgente'], 'El día anterior avisa «Cierra mañana»');

$tres = estadoVisible($reto, '2026-11-17');
verificar($tres['mencion'] === 'Cierra en 3 días', 'A tres días la mención lo indica');

$lejos = estadoVisible($reto, '2026-11-10');
verificar(
    $lejos['mencion'] === 'Abierto hasta el 20 nov 2026' && $lejos['urgente'] === false,
    'Sin urgencia la mención muestra el cierre'
);

$cerrado = estadoVisible($reto, '2026-11-25');
verificar(
    $cerrado['clave'] === 'cerrado'
    && $cerrado['etiqueta'] === 'Cerrado'
    && $cerrado['mencion'] === 'Cerró el 20 nov 2026',
    'El reto cerrado se nombra con su fecha'
);

$proximo = estadoVisible($reto, '2026-11-01');
verificar(
    $proximo['clave'] === 'proximo'
    && $proximo['etiqueta'] === 'Próximamente'
    && $proximo['mencion'] === 'Abre el 10 nov 2026',
    'El reto futuro indica cuándo abre'
);

$lista = [
    ['id' => 1, 'inicio' => '2026-11-10', 'fin' => '2026-11-20', 'puntos' => 10],
    ['id' => 2, 'inicio' => '2026-11-25', 'fin' => '2026-12-01', 'puntos' => 99],
    ['id' => 3, 'inicio' => '2026-10-01', 'fin' => '2026-11-10', 'puntos' => 50],
    ['id' => 4, 'inicio' => '2026-11-01', 'fin' => '2026-11-18', 'puntos' => 5],
];

$hoy = '2026-11-15';
verificar(
    array_column(ordenarRetos($lista, 'cierre', $hoy), 'id') === [4, 1, 2, 3],
    'El orden por cierre deja primero lo abierto y lo más urgente'
);
verificar(
    array_column(ordenarRetos($lista, 'puntos', $hoy), 'id') === [2, 3, 1, 4],
    'El orden por puntos va de mayor a menor'
);
verificar(
    array_column(ordenarRetos($lista, 'recientes', $hoy), 'id') === [4, 3, 2, 1],
    'El orden por recientes usa el identificador más alto'
);

verificar(
    retoDestacado(ordenarRetos($lista, 'cierre', $hoy), $hoy)['id'] === 4,
    'El destacado es el reto abierto que cierra antes'
);
verificar(retoDestacado([$lista[1], $lista[2]], $hoy) === null, 'Sin retos abiertos no hay destacado');

verificar(ordenCatalogo([]) === 'cierre', 'Sin parámetro se ordena por cierre');
verificar(ordenCatalogo(['orden' => 'puntos']) === 'puntos', 'Acepta un orden conocido');
verificar(ordenCatalogo(['orden' => 'otro']) === 'cierre', 'Un orden desconocido vuelve al de cierre');
verificar(ordenCatalogo(['orden' => ['x']]) === 'cierre', 'Un orden malformado no rompe la página');

echo 'TOTAL: ' . $count . ' comprobaciones de estado correctas.' . PHP_EOL;
