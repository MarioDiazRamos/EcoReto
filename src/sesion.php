<?php
declare(strict_types=1);

namespace EcoReto;

/**
 * Inicia la sesión con una ruta de almacenamiento escribible.
 *
 * Algunas instalaciones de PHP no permiten escribir en
 * /var/lib/php/sessions para el usuario que ejecuta el servidor.
 * EcoReto usa storage/sessions y, si no es posible, el directorio
 * temporal del sistema.
 */
function iniciarSesion(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $configurada = getenv('ECORETO_SESIONES');
    $candidatas = [];

    if (is_string($configurada) && trim($configurada) !== '') {
        $candidatas[] = $configurada;
    }

    $candidatas[] = dirname(__DIR__) . '/storage/sessions';
    $candidatas[] = sys_get_temp_dir() . '/ecoreto_sessions';

    foreach ($candidatas as $ruta) {
        if (!is_dir($ruta)) {
            @mkdir($ruta, 0775, true);
        }

        if (is_dir($ruta) && is_writable($ruta)) {
            session_save_path($ruta);
            break;
        }
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);

    session_start();
}
