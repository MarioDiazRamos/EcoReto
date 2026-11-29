<?php
declare(strict_types=1);

namespace EcoReto;

/**
 * HU-04: Administración de retos.
 *
 * Las funciones de este archivo concentran la validación y las
 * operaciones de escritura del CRUD. La capa HTTP
 * (public/admin_retos.php) sólo comprueba la sesión, el rol y el CSRF.
 */

function fechaIsoValida(string $valor): bool
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $valor) !== 1) {
        return false;
    }

    $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor);

    return $fecha instanceof \DateTimeImmutable
        && $fecha->format('Y-m-d') === $valor;
}

/**
 * Valida y normaliza los datos de un reto.
 *
 * @param array<string, mixed> $entrada
 * @return array{titulo:string,categoria:string,puntos:int,inicio:string,fin:string,descripcion:string,evidencia:string}
 */
function validarReto(array $entrada): array
{
    $titulo = is_string($entrada['titulo'] ?? null) ? trim($entrada['titulo']) : '';
    $categoria = is_string($entrada['categoria'] ?? null) ? trim($entrada['categoria']) : '';
    $inicio = is_string($entrada['inicio'] ?? null) ? trim($entrada['inicio']) : '';
    $fin = is_string($entrada['fin'] ?? null) ? trim($entrada['fin']) : '';
    $descripcion = is_string($entrada['descripcion'] ?? null) ? trim($entrada['descripcion']) : '';
    $evidencia = is_string($entrada['evidencia'] ?? null) ? trim($entrada['evidencia']) : '';
    $puntos = filter_var($entrada['puntos'] ?? null, FILTER_VALIDATE_INT);

    $errores = [];

    if (preg_match('/^.{1,120}$/usD', $titulo) !== 1) {
        $errores[] = 'El título debe tener entre 1 y 120 caracteres.';
    }
    if (preg_match('/^.{1,40}$/usD', $categoria) !== 1) {
        $errores[] = 'La categoría debe tener entre 1 y 40 caracteres.';
    }
    if ($puntos === false || $puntos < 1 || $puntos > 1000) {
        $errores[] = 'Los puntos deben ser un entero entre 1 y 1000.';
    }
    if (!fechaIsoValida($inicio)) {
        $errores[] = 'La fecha de inicio no es válida.';
    }
    if (!fechaIsoValida($fin)) {
        $errores[] = 'La fecha de cierre no es válida.';
    }
    if (fechaIsoValida($inicio) && fechaIsoValida($fin) && $fin < $inicio) {
        $errores[] = 'La fecha de cierre no puede ser anterior al inicio.';
    }
    if (preg_match('/^.{1,1000}$/usD', $descripcion) !== 1) {
        $errores[] = 'La descripción debe tener entre 1 y 1000 caracteres.';
    }
    if (preg_match('/^.{1,1000}$/usD', $evidencia) !== 1) {
        $errores[] = 'La evidencia esperada debe tener entre 1 y 1000 caracteres.';
    }

    if ($errores !== []) {
        throw new \InvalidArgumentException(implode(' ', $errores));
    }

    return [
        'titulo' => $titulo,
        'categoria' => $categoria,
        'puntos' => (int) $puntos,
        'inicio' => $inicio,
        'fin' => $fin,
        'descripcion' => $descripcion,
        'evidencia' => $evidencia,
    ];
}

/**
 * Lista todos los retos, activos e inactivos, con sus conteos.
 *
 * @return list<array<string, mixed>>
 */
function listarRetosAdmin(\PDO $db): array
{
    $consulta = $db->query(
        'SELECT r.id, r.titulo, r.descripcion, r.categoria,
                r.fecha_inicio AS inicio, r.fecha_fin AS fin,
                r.puntos, r.evidencia, r.activo,
                (SELECT COUNT(*) FROM participaciones p WHERE p.reto_id = r.id) AS participaciones,
                (SELECT COUNT(*) FROM participaciones p WHERE p.reto_id = r.id AND p.estado = \'pendiente\') AS pendientes
         FROM retos r
         ORDER BY r.id'
    );

    $filas = $consulta->fetchAll(\PDO::FETCH_ASSOC);
    foreach ($filas as &$fila) {
        foreach (['id', 'puntos', 'activo', 'participaciones', 'pendientes'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
    }
    unset($fila);

    return $filas;
}

function asegurarRetoExiste(\PDO $db, int $id): void
{
    $consulta = $db->prepare('SELECT id FROM retos WHERE id = ?');
    $consulta->execute([$id]);

    if ($consulta->fetchColumn() === false) {
        throw new \DomainException('El reto no existe.');
    }
}

/**
 * Crea un reto y devuelve su identificador.
 *
 * @param array<string, mixed> $entrada
 */
function crearReto(\PDO $db, array $entrada): int
{
    $datos = validarReto($entrada);

    $insertar = $db->prepare(
        'INSERT INTO retos
            (titulo, descripcion, categoria, fecha_inicio, fecha_fin, puntos, evidencia, activo)
         VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
    );
    $insertar->execute([
        $datos['titulo'],
        $datos['descripcion'],
        $datos['categoria'],
        $datos['inicio'],
        $datos['fin'],
        $datos['puntos'],
        $datos['evidencia'],
    ]);

    return (int) $db->lastInsertId();
}

/**
 * Actualiza los datos editables de un reto.
 *
 * @param array<string, mixed> $entrada
 */
function actualizarReto(\PDO $db, int $id, array $entrada): void
{
    if ($id <= 0) {
        throw new \InvalidArgumentException('El identificador del reto no es válido.');
    }

    $datos = validarReto($entrada);
    asegurarRetoExiste($db, $id);

    $actualizar = $db->prepare(
        'UPDATE retos
         SET titulo = ?, descripcion = ?, categoria = ?,
             fecha_inicio = ?, fecha_fin = ?, puntos = ?, evidencia = ?
         WHERE id = ?'
    );
    $actualizar->execute([
        $datos['titulo'],
        $datos['descripcion'],
        $datos['categoria'],
        $datos['inicio'],
        $datos['fin'],
        $datos['puntos'],
        $datos['evidencia'],
        $id,
    ]);
}

/**
 * Activa o desactiva un reto sin borrar su historial.
 */
function cambiarActivoReto(\PDO $db, int $id, bool $activo): void
{
    if ($id <= 0) {
        throw new \InvalidArgumentException('El identificador del reto no es válido.');
    }

    asegurarRetoExiste($db, $id);

    $actualizar = $db->prepare('UPDATE retos SET activo = ? WHERE id = ?');
    $actualizar->execute([$activo ? 1 : 0, $id]);
}

/**
 * Elimina un reto únicamente si no tiene participaciones.
 *
 * Si ya existen evidencias, se conserva el historial y se pide
 * desactivar el reto en lugar de borrarlo.
 */
function eliminarReto(\PDO $db, int $id): void
{
    if ($id <= 0) {
        throw new \InvalidArgumentException('El identificador del reto no es válido.');
    }

    asegurarRetoExiste($db, $id);

    $consulta = $db->prepare('SELECT COUNT(*) FROM participaciones WHERE reto_id = ?');
    $consulta->execute([$id]);
    $participaciones = (int) $consulta->fetchColumn();

    if ($participaciones > 0) {
        throw new \DomainException(
            'El reto tiene ' . $participaciones . ' participación(es) registrada(s). '
            . 'Desactívalo para conservar el historial.'
        );
    }

    $eliminar = $db->prepare('DELETE FROM retos WHERE id = ?');
    $eliminar->execute([$id]);
}
