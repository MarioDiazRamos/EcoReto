<?php
declare(strict_types=1);

namespace EcoReto;

/**
 * Abre (y si es necesario inicializa) la base SQLite de EcoReto.
 *
 * La conexión habitual se comparte por petición. Una ruta explícita crea
 * una conexión independiente, incluso SQLite en memoria durante pruebas.
 */
function abrirBaseDatos(?string $ruta = null): \PDO
{
    if ($ruta !== null) {
        return conectarBaseDatos($ruta);
    }

    static $db = null;
    if ($db instanceof \PDO) {
        return $db;
    }

    $configurada = getenv('ECORETO_DB');
    $ruta = is_string($configurada) && trim($configurada) !== ''
        ? $configurada
        : dirname(__DIR__) . '/storage/ecoreto.sqlite';

    return $db = conectarBaseDatos($ruta);
}

function conectarBaseDatos(string $ruta): \PDO
{
    $carpeta = dirname($ruta);
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true) && !is_dir($carpeta)) {
        throw new \RuntimeException('No se pudo crear la carpeta de la base de datos.');
    }

    $db = new \PDO('sqlite:' . $ruta);
    $db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');

    foreach (migraciones() as $archivo) {
        $sql = file_get_contents($archivo);
        if ($sql === false) {
            throw new \RuntimeException('No se pudo leer la migración ' . basename($archivo) . '.');
        }
        $db->exec($sql);
    }

    sembrarRetos($db);

    return $db;
}

/**
 * Migraciones aplicadas en orden. Cada una es idempotente.
 *
 * @return list<string>
 */
function migraciones(): array
{
    return [
        dirname(__DIR__) . '/database/001_identidad.sql',
        dirname(__DIR__) . '/database/002_participaciones.sql',
        dirname(__DIR__) . '/database/003_moderacion.sql',
        dirname(__DIR__) . '/database/004_administracion.sql',
        dirname(__DIR__) . '/database/005_seguridad_cuentas.sql',
    ];
}

/**
 * Inserta los retos de demostración una sola vez.
 *
 * La marca en `ajustes` evita que reaparezcan si un moderador
 * elimina los retos desde el panel de administración.
 */
function sembrarRetos(\PDO $db): void
{
    $marcar = $db->prepare(
        "INSERT INTO ajustes (clave, valor) VALUES ('semillas', '1')
         ON CONFLICT(clave) DO NOTHING"
    );

    $db->beginTransaction();
    try {
        $marcar->execute();
        if ($marcar->rowCount() === 0) {
            $db->commit();
            return;
        }

        $semillas = require __DIR__ . '/retos.php';
        $insertar = $db->prepare(
            'INSERT INTO retos
                (id, titulo, descripcion, categoria, fecha_inicio, fecha_fin, puntos, evidencia, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
             ON CONFLICT(id) DO NOTHING'
        );

        foreach ($semillas as $reto) {
            $insertar->execute([
                $reto['id'],
                $reto['titulo'],
                $reto['descripcion'],
                $reto['categoria'],
                $reto['inicio'],
                $reto['fin'],
                $reto['puntos'],
                $reto['evidencia'],
            ]);
        }

        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}
