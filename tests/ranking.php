<?php
declare(strict_types=1);

// Pruebas de la HU-05: ranking y estadísticas reales.
// Se utiliza SQLite en memoria para no tocar los datos reales.

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/ranking.php';

use function EcoReto\{
    estadisticasRanking,
    migraciones,
    rankingGrupos,
    rankingPersonas
};

function comprobarHU05(bool $condicion, string $descripcion): void
{
    if (!$condicion) {
        throw new RuntimeException('FALLO: ' . $descripcion);
    }

    echo 'OK: ' . $descripcion . PHP_EOL;
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

foreach (migraciones() as $migracion) {
    $db->exec((string) file_get_contents($migracion));
}

// Grupos: A y B con integrantes, C sin integrantes.
$db->exec(
    "INSERT INTO grupos (id, nombre) VALUES
        (1, 'Grupo Alfa'),
        (2, 'Grupo Beta'),
        (3, 'Grupo Cero')"
);

// Personas con y sin grupo.
$db->exec(
    "INSERT INTO participantes (id, usuario, nombre_visible, grupo_id, rol, password_hash)
     VALUES
        (1, 'ana', 'Ana', 1, 'participante', 'hash'),
        (2, 'beto', 'Beto', 1, 'participante', 'hash'),
        (3, 'carla', 'Carla', 2, 'participante', 'hash'),
        (4, 'diego', 'Diego', NULL, 'participante', 'hash')"
);

// Retos con distinto valor.
$db->exec(
    "INSERT INTO retos
        (id, titulo, descripcion, categoria, fecha_inicio, fecha_fin, puntos, evidencia, activo)
     VALUES
        (1, 'Reto de 40', 'Descripción', 'Agua', '2026-01-01', '2027-12-31', 40, 'Texto', 1),
        (2, 'Reto de 25', 'Descripción', 'Residuos', '2026-01-01', '2027-12-31', 25, 'Texto', 1)"
);

// Participaciones:
// 1: Ana aprueba el reto de 40.
// 2: Beto es rechazado en el reto de 40 y aprueba el de 25.
// 3: Carla aprueba el reto de 40 (empate con Ana).
// 4: Diego queda pendiente (cero puntos).
$db->exec(
    "INSERT INTO participaciones
        (id, reto_id, participante_id, evidencia_textual, estado)
     VALUES
        (1, 1, 1, 'Evidencia aprobada de Ana.', 'aprobada'),
        (2, 1, 2, 'Evidencia rechazada de Beto.', 'rechazada'),
        (3, 2, 2, 'Evidencia aprobada de Beto.', 'aprobada'),
        (4, 1, 3, 'Evidencia aprobada de Carla.', 'aprobada'),
        (5, 2, 4, 'Evidencia pendiente de Diego.', 'pendiente')"
);

$db->exec(
    "INSERT INTO puntos (participacion_id, participante_id, valor, otorgados_en)
     VALUES
        (1, 1, 40, '2026-11-20 10:00:00'),
        (3, 2, 25, '2026-11-21 10:00:00'),
        (4, 3, 40, '2026-11-22 10:00:00')"
);

// 1. Ranking por persona.
$personas = rankingPersonas($db);
comprobarHU05(count($personas) === 4, 'El ranking por persona incluye a todas las personas');

$porNombre = [];
foreach ($personas as $persona) {
    $porNombre[$persona['nombre_visible']] = $persona;
}

comprobarHU05(
    $porNombre['Ana']['puntos'] === 40
    && $porNombre['Carla']['puntos'] === 40
    && $porNombre['Beto']['puntos'] === 25
    && $porNombre['Diego']['puntos'] === 0,
    'Los puntos sólo cuentan participaciones aprobadas'
);

// 2. Empates y orden.
comprobarHU05(
    $personas[0]['puntos'] === 40
    && $personas[1]['puntos'] === 40
    && $personas[2]['puntos'] === 25
    && $personas[3]['puntos'] === 0,
    'El ranking se ordena de mayor a menor puntaje'
);
comprobarHU05(
    $personas[0]['posicion'] === 1
    && $personas[1]['posicion'] === 1
    && $personas[2]['posicion'] === 3
    && $personas[3]['posicion'] === 4,
    'Los empates comparten posición y la siguiente se salta'
);

// 3. Datos por persona.
comprobarHU05(
    $porNombre['Beto']['participaciones'] === 2
    && $porNombre['Beto']['aprobadas'] === 1,
    'El ranking distingue participaciones totales y aprobadas'
);
comprobarHU05(
    $porNombre['Diego']['puntos'] === 0
    && $porNombre['Diego']['aprobadas'] === 0,
    'Una participación pendiente aporta cero puntos'
);
comprobarHU05(
    $porNombre['Beto']['puntos'] === 25,
    'Una participación rechazada no altera los puntos'
);
comprobarHU05(
    $porNombre['Diego']['grupo'] === 'Sin grupo',
    'Las personas sin grupo se muestran como Sin grupo'
);

// 4. Ranking por grupo.
$grupos = rankingGrupos($db);
$porGrupo = [];
foreach ($grupos as $grupo) {
    $porGrupo[$grupo['nombre']] = $grupo;
}

comprobarHU05(
    $porGrupo['Grupo Alfa']['puntos'] === 65
    && $porGrupo['Grupo Alfa']['miembros'] === 2,
    'El grupo suma los puntos de sus integrantes'
);
comprobarHU05(
    $porGrupo['Grupo Beta']['puntos'] === 40
    && $porGrupo['Grupo Cero']['puntos'] === 0,
    'Los grupos sin puntos aparecen con cero'
);
comprobarHU05(
    $grupos[0]['nombre'] === 'Grupo Alfa'
    && $grupos[0]['posicion'] === 1
    && $grupos[1]['nombre'] === 'Grupo Beta'
    && $grupos[2]['nombre'] === 'Grupo Cero',
    'El ranking por grupo se ordena por puntos'
);

// 5. Estadísticas.
$estadisticas = estadisticasRanking($db);
comprobarHU05(
    $estadisticas['participantes'] === 4
    && $estadisticas['retos_activos'] === 2,
    'Las estadísticas cuentan personas y retos activos'
);
comprobarHU05(
    $estadisticas['participaciones'] === 5
    && $estadisticas['pendientes'] === 1
    && $estadisticas['aprobadas'] === 3
    && $estadisticas['rechazadas'] === 1,
    'Las estadísticas desglosan los estados de participación'
);
comprobarHU05(
    $estadisticas['puntos_otorgados'] === 105,
    'Los puntos otorgados coinciden con los asientos persistentes'
);

echo PHP_EOL, 'Pruebas de ranking y estadísticas completadas.', PHP_EOL;
