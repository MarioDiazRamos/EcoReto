<?php
declare(strict_types=1);

// Pruebas de la HU-04: administración de retos.
// Se utiliza SQLite en memoria para no tocar los datos reales.

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/retos_admin.php';

use function EcoReto\{
    actualizarReto,
    cambiarActivoReto,
    crearReto,
    eliminarReto,
    listarRetosAdmin,
    migraciones,
    sembrarRetos,
    validarReto
};

function comprobarHU04(bool $condicion, string $descripcion): void
{
    if (!$condicion) {
        throw new RuntimeException('FALLO: ' . $descripcion);
    }

    echo 'OK: ' . $descripcion . PHP_EOL;
}

function esperarErrorHU04(callable $accion, string $tipo, string $descripcion): void
{
    try {
        $accion();
    } catch (Throwable $error) {
        if (!($error instanceof $tipo)) {
            throw $error;
        }

        comprobarHU04(true, $descripcion);
        return;
    }

    throw new RuntimeException('FALLO: ' . $descripcion);
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

foreach (migraciones() as $migracion) {
    $db->exec((string) file_get_contents($migracion));
}

$db->exec(
    "INSERT INTO participantes (id, usuario, nombre_visible, rol, password_hash)
     VALUES
        (1, 'moderador', 'Moderador', 'moderador', 'hash'),
        (2, 'ana', 'Ana', 'participante', 'hash')"
);

$datos = [
    'titulo' => 'Reto de prueba',
    'categoria' => 'Agua',
    'puntos' => '30',
    'inicio' => '2026-11-01',
    'fin' => '2026-11-30',
    'descripcion' => 'Descripción del reto de prueba.',
    'evidencia' => 'Evidencia esperada del reto.',
];

// 1. Crear un reto válido.
$id = crearReto($db, $datos);
comprobarHU04($id > 0, 'Crear un reto devuelve un identificador válido');

// 2. El reto aparece en la administración.
$lista = listarRetosAdmin($db);
comprobarHU04(
    count($lista) === 1
    && $lista[0]['titulo'] === 'Reto de prueba'
    && $lista[0]['activo'] === 1
    && $lista[0]['participaciones'] === 0,
    'El listado administrativo incluye el reto recién creado'
);

// 3. Validaciones de fechas.
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'titulo' => 'Fechas invertidas', 'inicio' => '2026-12-10', 'fin' => '2026-12-01']),
    InvalidArgumentException::class,
    'Se rechaza un cierre anterior al inicio'
);
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'titulo' => 'Fecha imposible', 'inicio' => '2026-02-30', 'fin' => '2026-03-05']),
    InvalidArgumentException::class,
    'Se rechaza una fecha de calendario imposible'
);

// 4. Validaciones de puntos y textos.
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'puntos' => '0']),
    InvalidArgumentException::class,
    'Se rechazan los puntos en cero'
);
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'puntos' => '1001']),
    InvalidArgumentException::class,
    'Se rechazan los puntos fuera del máximo'
);
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'titulo' => '   ']),
    InvalidArgumentException::class,
    'Se rechaza un título vacío'
);
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'descripcion' => str_repeat('a', 1001)]),
    InvalidArgumentException::class,
    'Se rechaza una descripción demasiado larga'
);
esperarErrorHU04(
    fn() => crearReto($db, [...$datos, 'evidencia' => '']),
    InvalidArgumentException::class,
    'Se rechaza la evidencia esperada vacía'
);

// 5. No se guardaron retos inválidos.
comprobarHU04(count(listarRetosAdmin($db)) === 1, 'Los intentos inválidos no crean retos');

// 6. Editar un reto existente.
$editado = [
    ...$datos,
    'titulo' => 'Reto editado',
    'puntos' => 45,
    'categoria' => 'Residuos',
];
actualizarReto($db, $id, $editado);
$lista = listarRetosAdmin($db);
comprobarHU04(
    $lista[0]['titulo'] === 'Reto editado'
    && $lista[0]['puntos'] === 45
    && $lista[0]['categoria'] === 'Residuos'
    && $lista[0]['inicio'] === '2026-11-01',
    'La edición actualiza los campos del reto'
);

// 7. Editar un reto inexistente.
esperarErrorHU04(
    fn() => actualizarReto($db, 999999, $editado),
    DomainException::class,
    'Se rechaza la edición de un reto inexistente'
);

// 8. Desactivar y reactivar.
cambiarActivoReto($db, $id, false);
comprobarHU04(listarRetosAdmin($db)[0]['activo'] === 0, 'El reto se puede desactivar');
cambiarActivoReto($db, $id, true);
comprobarHU04(listarRetosAdmin($db)[0]['activo'] === 1, 'El reto se puede reactivar');

// 9. Eliminar un reto sin participaciones.
$segundo = crearReto($db, [...$datos, 'titulo' => 'Reto desechable']);
eliminarReto($db, $segundo);
comprobarHU04(count(listarRetosAdmin($db)) === 1, 'Se elimina un reto sin participaciones');

// 10. Un reto con participaciones no se puede eliminar.
$db->prepare(
    'INSERT INTO participaciones (reto_id, participante_id, evidencia_textual)
     VALUES (?, ?, ?)'
)->execute([$id, 2, 'Evidencia registrada para conservar el historial.']);

$lista = listarRetosAdmin($db);
comprobarHU04(
    $lista[0]['participaciones'] === 1 && $lista[0]['pendientes'] === 1,
    'El listado cuenta participaciones y pendientes'
);

esperarErrorHU04(
    fn() => eliminarReto($db, $id),
    DomainException::class,
    'Se rechaza eliminar un reto con participaciones'
);
comprobarHU04(
    count(listarRetosAdmin($db)) === 1,
    'El reto con historial permanece después del intento de borrado'
);

// 11. El validador normaliza los tipos.
$normalizado = validarReto($datos);
comprobarHU04(
    $normalizado['puntos'] === 30 && is_int($normalizado['puntos']),
    'La validación normaliza los puntos a entero'
);

// 12. La siembra inicial ocurre una sola vez: si un moderador
// elimina todos los retos, no reaparecen en la siguiente petición.
$dbSemillas = new PDO('sqlite::memory:');
$dbSemillas->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbSemillas->exec('PRAGMA foreign_keys = ON');
foreach (migraciones() as $migracion) {
    $dbSemillas->exec((string) file_get_contents($migracion));
}

sembrarRetos($dbSemillas);
comprobarHU04(
    (int) $dbSemillas->query('SELECT COUNT(*) FROM retos')->fetchColumn() === 6,
    'La siembra inicial crea los seis retos de demostración'
);

$dbSemillas->exec('DELETE FROM retos');
sembrarRetos($dbSemillas);
comprobarHU04(
    (int) $dbSemillas->query('SELECT COUNT(*) FROM retos')->fetchColumn() === 0,
    'Los retos eliminados no reaparecen al reiniciar la aplicación'
);

echo PHP_EOL, 'Pruebas de administración de retos completadas.', PHP_EOL;
