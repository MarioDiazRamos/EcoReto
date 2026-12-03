<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';

use function EcoReto\{abrirBaseDatos, crearAdministradorInicial};

$claveTemporal = crearAdministradorInicial(abrirBaseDatos());
if ($claveTemporal === null) {
    fwrite(STDOUT, "El usuario admin ya existe. Su contraseña y su rol se conservaron.\n");
    exit;
}

fwrite(STDOUT, "Usuario: admin\nContraseña temporal: {$claveTemporal}\n");
fwrite(STDOUT, "Cámbiala al iniciar sesión para habilitar los paneles protegidos.\n");
