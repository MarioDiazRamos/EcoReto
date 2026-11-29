<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';

use function EcoReto\abrirBaseDatos;
use function EcoReto\autenticar;

$db = abrirBaseDatos();

echo 'Usuario: ';
$usuario = trim((string) fgets(STDIN));

echo 'Clave: ';
$clave = rtrim((string) fgets(STDIN), "\r\n");

$cuenta = autenticar($db, $usuario, $clave);

if ($cuenta === null) {
    echo 'Acceso denegado.', PHP_EOL;
} else {
    echo "Acceso correcto. Usuario: {$cuenta['usuario']} | Rol: {$cuenta['rol']}", PHP_EOL;
}
