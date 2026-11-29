<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';

use function EcoReto\abrirBaseDatos;

$db = abrirBaseDatos();
$restablecerClaves = in_array('--restablecer-claves', $argv, true);

/**
 * Devuelve el id del grupo, creándolo si no existe.
 */
function asegurarGrupo(PDO $db, string $nombre): int
{
    $consulta = $db->prepare('SELECT id FROM grupos WHERE nombre = ?');
    $consulta->execute([$nombre]);
    $id = $consulta->fetchColumn();

    if ($id !== false) {
        return (int) $id;
    }

    $insertar = $db->prepare('INSERT INTO grupos (nombre) VALUES (?)');
    $insertar->execute([$nombre]);

    return (int) $db->lastInsertId();
}

$grupos = [
    'rodo_demo' => asegurarGrupo($db, 'Grupo Bosque'),
    'mod_demo' => asegurarGrupo($db, 'Grupo Río'),
];

$insertar = $db->prepare(
    'INSERT INTO participantes (usuario, nombre_visible, grupo_id, rol, password_hash)
     VALUES (?, ?, ?, ?, ?)
     ON CONFLICT(usuario) DO NOTHING'
);
$asignarGrupo = $db->prepare(
    'UPDATE participantes SET grupo_id = ? WHERE usuario = ? AND grupo_id IS NULL'
);
$restablecerClave = $db->prepare(
    'UPDATE participantes SET password_hash = ? WHERE usuario = ?'
);

$cuentas = [
    ['rodo_demo', 'Rodó de prueba', 'participante'],
    ['mod_demo', 'Moderador de prueba', 'moderador'],
];

$db->beginTransaction();

foreach ($cuentas as [$usuario, $nombre, $rol]) {
    $clave = bin2hex(random_bytes(8));
    $hash = password_hash($clave, PASSWORD_DEFAULT);

    $insertar->execute([$usuario, $nombre, $grupos[$usuario], $rol, $hash]);

    if ($insertar->rowCount() === 1) {
        echo "Creado: $usuario | Rol: $rol | Clave: $clave", PHP_EOL;
    } elseif ($restablecerClaves) {
        $restablecerClave->execute([$hash, $usuario]);
        $asignarGrupo->execute([$grupos[$usuario], $usuario]);
        echo "Clave restablecida: $usuario | Rol: $rol | Clave: $clave", PHP_EOL;
    } else {
        $asignarGrupo->execute([$grupos[$usuario], $usuario]);
        echo "Ya existe: $usuario", PHP_EOL;
    }
}

$db->commit();

echo PHP_EOL, 'Cuentas de demostración listas. Conserva las claves mostradas.', PHP_EOL;
echo 'Inicia sesión en /login.php y administra retos desde /admin_retos.php.', PHP_EOL;
