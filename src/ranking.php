<?php
declare(strict_types=1);

namespace EcoReto;

/**
 * HU-05: Ranking y estadísticas con datos persistentes.
 *
 * Los puntos sólo proceden de la tabla `puntos`, que a su vez
 * únicamente contiene asientos de participaciones aprobadas.
 */

/**
 * Ranking por persona ordenado de mayor a menor puntaje.
 *
 * Incluye a todas las personas registradas para que el ranking
 * sea transparente incluso cuando todavía no tienen puntos.
 *
 * @return list<array<string, mixed>>
 */
function rankingPersonas(\PDO $db): array
{
    $consulta = $db->query(
        "SELECT u.id,
                u.nombre_visible,
                COALESCE(g.nombre, 'Sin grupo') AS grupo,
                COUNT(p.id) AS participaciones,
                COALESCE(SUM(CASE WHEN p.estado = 'aprobada' THEN 1 ELSE 0 END), 0) AS aprobadas,
                COALESCE(SUM(CASE WHEN p.estado = 'aprobada' THEN COALESCE(pt.valor, 0) ELSE 0 END), 0) AS puntos
         FROM participantes u
         LEFT JOIN grupos g ON g.id = u.grupo_id
         LEFT JOIN participaciones p ON p.participante_id = u.id
         LEFT JOIN puntos pt ON pt.participacion_id = p.id
         GROUP BY u.id, u.nombre_visible, g.nombre
         ORDER BY puntos DESC, u.nombre_visible COLLATE NOCASE, u.id"
    );

    $filas = [];
    foreach ($consulta->fetchAll(\PDO::FETCH_ASSOC) as $fila) {
        foreach (['id', 'participaciones', 'aprobadas', 'puntos'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        $filas[] = $fila;
    }

    return asignarPosiciones($filas);
}

/**
 * Ranking por grupo. Los grupos sin integrantes aparecen con cero.
 *
 * @return list<array<string, mixed>>
 */
function rankingGrupos(\PDO $db): array
{
    $consulta = $db->query(
        "SELECT g.id,
                g.nombre,
                COUNT(DISTINCT u.id) AS miembros,
                COALESCE(SUM(pt.valor), 0) AS puntos
         FROM grupos g
         LEFT JOIN participantes u ON u.grupo_id = g.id
         LEFT JOIN participaciones p
                ON p.participante_id = u.id AND p.estado = 'aprobada'
         LEFT JOIN puntos pt ON pt.participacion_id = p.id
         GROUP BY g.id, g.nombre
         ORDER BY puntos DESC, g.nombre COLLATE NOCASE"
    );

    $filas = [];
    foreach ($consulta->fetchAll(\PDO::FETCH_ASSOC) as $fila) {
        foreach (['id', 'miembros', 'puntos'] as $campo) {
            $fila[$campo] = (int) $fila[$campo];
        }
        $filas[] = $fila;
    }

    return asignarPosiciones($filas);
}

/**
 * Asigna posiciones con empates: 1, 1, 3, 4…
 *
 * @param list<array<string, mixed>> $filas ordenadas por puntos desc.
 * @return list<array<string, mixed>>
 */
function asignarPosiciones(array $filas): array
{
    $posicion = 0;
    $puntosAnteriores = null;

    foreach ($filas as $indice => &$fila) {
        $puntos = (int) $fila['puntos'];
        if ($puntosAnteriores === null || $puntos !== $puntosAnteriores) {
            $posicion = $indice + 1;
            $puntosAnteriores = $puntos;
        }
        $fila['posicion'] = $posicion;
    }
    unset($fila);

    return $filas;
}

/**
 * Estadísticas generales de participación y puntos.
 *
 * @return array{participantes:int,retos_activos:int,participaciones:int,pendientes:int,aprobadas:int,rechazadas:int,puntos_otorgados:int}
 */
function estadisticasRanking(\PDO $db): array
{
    $fila = $db->query(
        "SELECT
            (SELECT COUNT(*) FROM participantes) AS participantes,
            (SELECT COUNT(*) FROM retos WHERE activo = 1) AS retos_activos,
            (SELECT COUNT(*) FROM participaciones) AS participaciones,
            (SELECT COUNT(*) FROM participaciones WHERE estado = 'pendiente') AS pendientes,
            (SELECT COUNT(*) FROM participaciones WHERE estado = 'aprobada') AS aprobadas,
            (SELECT COUNT(*) FROM participaciones WHERE estado = 'rechazada') AS rechazadas,
            (SELECT COALESCE(SUM(valor), 0) FROM puntos) AS puntos_otorgados"
    )->fetch(\PDO::FETCH_ASSOC);

    if ($fila === false) {
        $fila = [];
    }

    $estadisticas = [];
    foreach (['participantes', 'retos_activos', 'participaciones', 'pendientes', 'aprobadas', 'rechazadas', 'puntos_otorgados'] as $campo) {
        $estadisticas[$campo] = (int) ($fila[$campo] ?? 0);
    }

    return $estadisticas;
}
