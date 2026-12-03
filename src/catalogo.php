<?php
declare(strict_types=1);
namespace EcoReto;

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function retos(): array
{
    require_once __DIR__ . '/base_datos.php';
    $db = abrirBaseDatos();
    $consulta = $db->query(
        'SELECT id, titulo, categoria, puntos, fecha_inicio AS inicio,
                fecha_fin AS fin, descripcion, evidencia
         FROM retos
         WHERE activo = 1
         ORDER BY id'
    );
    $registros = $consulta->fetchAll(\PDO::FETCH_ASSOC);
    return array_map(static function (array $reto): array {
        $reto['id'] = (int) $reto['id'];
        $reto['puntos'] = (int) $reto['puntos'];
        return $reto;
    }, $registros);
}

function categorias(): array
{
    return array_values(array_unique(array_column(retos(), 'categoria')));
}

function normalizar(string $texto): string
{
    return strtolower(strtr($texto, ['Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n','á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']));
}

function leerTexto(array $entrada, string $clave, int $limite): string
{
    $valor = $entrada[$clave] ?? '';
    if (!is_string($valor) || preg_match('//u', $valor) !== 1 || preg_match_all('/./us', $valor) > $limite) {
        throw new \InvalidArgumentException('Parámetro inválido: ' . $clave);
    }
    return trim($valor);
}

function filtros(array $entrada): array
{
    $q = leerTexto($entrada, 'q', 160);
    $categoria = leerTexto($entrada, 'category', 40);
    if ($categoria !== '' && !in_array($categoria, categorias(), true)) {
        throw new \InvalidArgumentException('Categoría desconocida.');
    }
    return [$q, $categoria];
}

function buscar(string $q, string $categoria): array
{
    $consulta = normalizar($q);
    return array_values(array_filter(retos(), static function (array $reto) use ($consulta, $categoria): bool {
        return ($categoria === '' || $reto['categoria'] === $categoria)
            && ($consulta === '' || str_contains(normalizar($reto['titulo'] . ' ' . $reto['descripcion']), $consulta));
    }));
}

function encontrar(array $entrada): ?array
{
    $id = leerTexto($entrada, 'id', 9);
    if (!preg_match('/^[1-9][0-9]{0,8}$/D', $id)) {
        throw new \InvalidArgumentException('El identificador del reto debe ser un entero positivo.');
    }
    foreach (retos() as $reto) {
        if ($reto['id'] === (int) $id) { return $reto; }
    }
    return null;
}

/** Fecha de hoy en la zona del proyecto, en formato Y-m-d. */
function hoyLocal(): string
{
    return (new \DateTimeImmutable('now', new \DateTimeZone('America/Mexico_City')))->format('Y-m-d');
}

/**
 * Estado de un reto para una fecha dada: abierto, proximo o cerrado.
 * Los extremos cuentan como abiertos: el primer y el último día son válidos.
 */
function estadoReto(array $reto, ?string $hoy = null): string
{
    $hoy ??= hoyLocal();
    if ($hoy < $reto['inicio']) {
        return 'proximo';
    }
    if ($hoy > $reto['fin']) {
        return 'cerrado';
    }
    return 'abierto';
}

/** Días entre hoy y una fecha Y-m-d; negativo si la fecha ya pasó. */
function diasHasta(string $fecha, ?string $hoy = null): int
{
    $hoy ??= hoyLocal();
    $zona = new \DateTimeZone('UTC');
    $desde = new \DateTimeImmutable($hoy . ' 00:00:00', $zona);
    $hasta = new \DateTimeImmutable($fecha . ' 00:00:00', $zona);
    return (int) $desde->diff($hasta)->format('%r%a');
}

/** Orden elegido en el catálogo; cualquier valor desconocido vuelve al de cierre. */
function ordenCatalogo(array $entrada): string
{
    $orden = $entrada['orden'] ?? 'cierre';
    return is_string($orden) && in_array($orden, ['cierre', 'puntos', 'recientes'], true) ? $orden : 'cierre';
}

/**
 * Ordena sin tocar la consulta: primero lo que se puede hacer.
 * cierre = abiertos por fecha de fin, luego próximos y cerrados.
 */
function ordenarRetos(array $retos, string $orden, ?string $hoy = null): array
{
    $hoy ??= hoyLocal();
    $rango = ['abierto' => 0, 'proximo' => 1, 'cerrado' => 2];

    usort($retos, static function (array $a, array $b) use ($orden, $hoy, $rango): int {
        if ($orden === 'puntos') {
            if ($a['puntos'] !== $b['puntos']) {
                return $b['puntos'] <=> $a['puntos'];
            }
            return [$a['fin'], $a['id']] <=> [$b['fin'], $b['id']];
        }

        if ($orden === 'recientes') {
            return $b['id'] <=> $a['id'];
        }

        $estadoA = $rango[estadoReto($a, $hoy)];
        $estadoB = $rango[estadoReto($b, $hoy)];
        if ($estadoA !== $estadoB) {
            return $estadoA <=> $estadoB;
        }

        return match ($estadoA) {
            0 => [$a['fin'], $a['id']] <=> [$b['fin'], $b['id']],
            1 => [$a['inicio'], $a['id']] <=> [$b['inicio'], $b['id']],
            default => [$b['fin'], $b['id']] <=> [$a['fin'], $a['id']],
        };
    });

    return $retos;
}

/** Primer reto abierto del arreglo ya ordenado; null si no hay ninguno. */
function retoDestacado(array $retos, ?string $hoy = null): ?array
{
    $hoy ??= hoyLocal();
    foreach ($retos as $reto) {
        if (estadoReto($reto, $hoy) === 'abierto') {
            return $reto;
        }
    }
    return null;
}
