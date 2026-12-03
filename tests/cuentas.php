<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';

use function EcoReto\{
    abrirBaseDatos,
    autenticar,
    cambiarClave,
    crearCuentaParticipante,
    sembrarAdministradorInicial
};

function verificarCuenta(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException('FALLO: ' . $mensaje);
    }

    echo 'OK: ' . $mensaje . PHP_EOL;
}

$ruta = tempnam(sys_get_temp_dir(), 'ecoreto_cuentas_');
if ($ruta === false) {
    throw new RuntimeException('No se pudo crear la base temporal.');
}
putenv('ECORETO_DB=' . $ruta);

try {
    $db = abrirBaseDatos();
    $admin = autenticar($db, 'admin', 'admin');
    verificarCuenta(
        $admin !== null
        && $admin['rol'] === 'moderador'
        && $admin['debe_cambiar_clave'],
        'La cuenta inicial admin exige cambiar su contraseña'
    );

    sembrarAdministradorInicial($db);
    $cuentasAdmin = (int) $db->query(
        "SELECT COUNT(*) FROM participantes WHERE usuario = 'admin'"
    )->fetchColumn();
    verificarCuenta($cuentasAdmin === 1, 'La cuenta inicial se crea una sola vez');

    $id = crearCuentaParticipante(
        $db,
        'Ana García',
        'ana_demo',
        'clave-segura-123',
        'clave-segura-123'
    );
    $ana = autenticar($db, 'ana_demo', 'clave-segura-123');
    verificarCuenta(
        $id > 0
        && $ana !== null
        && $ana['rol'] === 'participante'
        && !$ana['debe_cambiar_clave'],
        'El registro crea una cuenta participante autenticable'
    );

    $duplicada = false;
    try {
        crearCuentaParticipante(
            $db,
            'Otra Ana',
            'ana_demo',
            'clave-segura-456',
            'clave-segura-456'
        );
    } catch (DomainException) {
        $duplicada = true;
    }
    verificarCuenta($duplicada, 'El registro rechaza nombres de usuario duplicados');

    $claveDebil = false;
    try {
        crearCuentaParticipante($db, 'Luis', 'luis_demo', 'corta', 'corta');
    } catch (InvalidArgumentException) {
        $claveDebil = true;
    }
    verificarCuenta($claveDebil, 'El registro exige contraseñas de al menos 12 caracteres');

    $confirmacionIncorrecta = false;
    try {
        crearCuentaParticipante(
            $db,
            'Luis',
            'luis_demo',
            'clave-segura-123',
            'clave-segura-456'
        );
    } catch (InvalidArgumentException) {
        $confirmacionIncorrecta = true;
    }
    verificarCuenta($confirmacionIncorrecta, 'El registro verifica la confirmación de contraseña');

    $claveActualIncorrecta = false;
    try {
        cambiarClave($db, $admin['participante_id'], 'incorrecta', 'otra-clave-1234', 'otra-clave-1234');
    } catch (DomainException) {
        $claveActualIncorrecta = true;
    }
    verificarCuenta($claveActualIncorrecta, 'El cambio exige la contraseña actual');

    cambiarClave(
        $db,
        $admin['participante_id'],
        'admin',
        'admin-clave-nueva-2026',
        'admin-clave-nueva-2026'
    );
    $adminActualizado = autenticar($db, 'admin', 'admin-clave-nueva-2026');
    verificarCuenta(
        autenticar($db, 'admin', 'admin') === null
        && $adminActualizado !== null
        && !$adminActualizado['debe_cambiar_clave'],
        'El cambio reemplaza la contraseña temporal y elimina la obligación inicial'
    );

    $rolRegistro = $db->query(
        "SELECT rol FROM participantes WHERE usuario = 'ana_demo'"
    )->fetchColumn();
    verificarCuenta($rolRegistro === 'participante', 'El auto-registro no puede crear administradores');
} finally {
    putenv('ECORETO_DB');
    unset($db);
    gc_collect_cycles();
    if (is_file($ruta) && !unlink($ruta)) {
        throw new RuntimeException('No se pudo eliminar la base temporal: ' . $ruta);
    }
}

echo 'Todas las pruebas de cuentas pasaron.' . PHP_EOL;
