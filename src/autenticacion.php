<?php
declare(strict_types=1);

namespace EcoReto;

function autenticar(\PDO $db, string $usuario, string $clave): ?array
{
    $consulta = $db->prepare(
        'SELECT p.id, p.usuario, p.rol, p.password_hash,
                COALESCE(c.debe_cambiar_clave, 0) AS debe_cambiar_clave
         FROM participantes p
         LEFT JOIN credenciales_cuenta c ON c.participante_id = p.id
         WHERE p.usuario = ?'
    );
    $consulta->execute([trim($usuario)]);
    $cuenta = $consulta->fetch(\PDO::FETCH_ASSOC);

    if ($cuenta === false || !password_verify($clave, $cuenta['password_hash'])) {
        return null;
    }

    return [
        'participante_id' => (int) $cuenta['id'],
        'usuario' => $cuenta['usuario'],
        'rol' => $cuenta['rol'],
        'debe_cambiar_clave' => (bool) $cuenta['debe_cambiar_clave'],
    ];
}

function crearCuentaParticipante(
    \PDO $db,
    string $nombreVisible,
    string $usuario,
    string $clave,
    string $confirmacion
): int {
    $nombreVisible = trim($nombreVisible);
    $usuario = trim($usuario);

    if (preg_match('/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N} .\'’-]{0,79}$/uD', $nombreVisible) !== 1) {
        throw new \InvalidArgumentException('Escribe un nombre visible de hasta 80 caracteres.');
    }
    if (preg_match('/^[\p{L}\p{N}_.-]{3,30}$/uD', $usuario) !== 1) {
        throw new \InvalidArgumentException(
            'El usuario debe tener entre 3 y 30 caracteres: letras, números, punto, guion o guion bajo.'
        );
    }
    if (preg_match('/^.{12,}$/usD', $clave) !== 1) {
        throw new \InvalidArgumentException('La contraseña debe tener al menos 12 caracteres.');
    }
    if (!hash_equals($clave, $confirmacion)) {
        throw new \InvalidArgumentException('Las contraseñas no coinciden.');
    }

    try {
        $insertar = $db->prepare(
            'INSERT INTO participantes (usuario, nombre_visible, rol, password_hash)
             VALUES (?, ?, \'participante\', ?)'
        );
        $insertar->execute([
            $usuario,
            $nombreVisible,
            password_hash($clave, PASSWORD_DEFAULT),
        ]);
    } catch (\PDOException $e) {
        if (str_contains($e->getMessage(), 'participantes.usuario')) {
            throw new \DomainException('Ese nombre de usuario ya está registrado.', 0, $e);
        }
        throw $e;
    }

    return (int) $db->lastInsertId();
}

function cambiarClave(
    \PDO $db,
    int $participanteId,
    string $claveActual,
    string $claveNueva,
    string $confirmacion
): void {
    if ($participanteId < 1) {
        throw new \InvalidArgumentException('La cuenta no es válida.');
    }
    if (preg_match('/^.{12,}$/usD', $claveNueva) !== 1) {
        throw new \InvalidArgumentException('La nueva contraseña debe tener al menos 12 caracteres.');
    }
    if (!hash_equals($claveNueva, $confirmacion)) {
        throw new \InvalidArgumentException('Las contraseñas nuevas no coinciden.');
    }

    $consulta = $db->prepare(
        'SELECT password_hash FROM participantes WHERE id = ?'
    );
    $consulta->execute([$participanteId]);
    $hashActual = $consulta->fetchColumn();

    if (!is_string($hashActual) || !password_verify($claveActual, $hashActual)) {
        throw new \DomainException('La contraseña actual es incorrecta.');
    }
    if (password_verify($claveNueva, $hashActual)) {
        throw new \InvalidArgumentException('La nueva contraseña debe ser diferente de la actual.');
    }

    $db->beginTransaction();
    try {
        $actualizar = $db->prepare(
            'UPDATE participantes SET password_hash = ? WHERE id = ?'
        );
        $actualizar->execute([
            password_hash($claveNueva, PASSWORD_DEFAULT),
            $participanteId,
        ]);

        $marcar = $db->prepare(
            'INSERT INTO credenciales_cuenta (participante_id, debe_cambiar_clave)
             VALUES (?, 0)
             ON CONFLICT(participante_id)
             DO UPDATE SET debe_cambiar_clave = 0'
        );
        $marcar->execute([$participanteId]);
        $db->commit();
    } catch (\Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}