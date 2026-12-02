<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/vista.php';
use function EcoReto\{filtros,buscar,categorias,ordenarRetos,ordenCatalogo,retoDestacado,estadoVisible,escapar,cabecera,pie,errorPagina,fechaLegible};
$ruta = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($ruta, ['/', '/index.php'], true)) { errorPagina(404, 'La página solicitada no existe.'); }
try { [$q, $categoria] = filtros($_GET); } catch (InvalidArgumentException $e) { errorPagina(400, $e->getMessage()); }

$orden = ordenCatalogo($_GET);
$resultados = ordenarRetos(buscar($q, $categoria), $orden);
$total = count($resultados);
$hayFiltros = $q !== '' || $categoria !== '';
$destacado = $hayFiltros ? null : retoDestacado($resultados);

// Reconstruye la URL del catálogo conservando lo que no cambia.
$enlace = static function (array $cambios) use ($q, $categoria, $orden): string {
    $parametros = [];
    if ($q !== '') { $parametros['q'] = $q; }
    if ($categoria !== '') { $parametros['category'] = $categoria; }
    if ($orden !== 'cierre') { $parametros['orden'] = $orden; }
    foreach ($cambios as $clave => $valor) {
        if ($valor === null || $valor === '') {
            unset($parametros[$clave]);
        } else {
            $parametros[$clave] = $valor;
        }
    }
    if (($parametros['orden'] ?? 'cierre') === 'cierre') {
        unset($parametros['orden']);
    }
    return '/index.php' . ($parametros === [] ? '' : '?' . http_build_query($parametros));
};

$ordenes = [
    'cierre' => 'Cierran pronto',
    'puntos' => 'Más puntos',
    'recientes' => 'Más recientes',
];

$motivoVacio = match (true) {
    $q !== '' && $categoria !== '' => 'Ningún reto de ' . $categoria . ' coincide con «' . $q . '». Prueba otra palabra o quita el filtro.',
    $q !== '' => 'Ningún reto coincide con «' . $q . '». Prueba otra palabra o revisa todas las categorías.',
    $categoria !== '' => 'No hay retos publicados en ' . $categoria . ' por ahora.',
    default => 'Todavía no hay retos publicados.',
};

cabecera('Explora los retos', 'retos');
?>
<section class="portada">
<div class="portada__texto">
<p class="antetitulo">Tu siguiente paso cuenta</p>
<h1 class="portada__titulo">Cambia un hábito.<br>Inspira a tu comunidad.</h1>
<p class="entradilla">Encuentra un reto, comparte tu experiencia y construye un impacto que podamos ver juntos.</p>
</div>
<aside class="portada__guia" aria-labelledby="como-funciona">
<h2 class="portada__guia-titulo" id="como-funciona">Cómo funciona</h2>
<ol class="guia">
<li class="guia__paso">Elige una acción</li>
<li class="guia__paso">Describe tu participación</li>
<li class="guia__paso">Espera la validación</li>
</ol>
<p class="portada__guia-nota">Los puntos se otorgan únicamente después de aprobar la evidencia.</p>
</aside>
</section>

<?php if ($destacado !== null): ?>
<?php $estadoDestacado = estadoVisible($destacado); ?>
<section class="destacado" aria-labelledby="destacado-titulo">
<p class="destacado__etiqueta"><?= escapar($estadoDestacado['urgente'] ? $estadoDestacado['mencion'] : $estadoDestacado['etiqueta']) ?> · <?= escapar($destacado['categoria']) ?></p>
<h2 class="destacado__titulo" id="destacado-titulo"><a href="/reto.php?id=<?= $destacado['id'] ?>"><?= escapar($destacado['titulo']) ?></a></h2>
<p class="destacado__texto"><?= escapar($destacado['descripcion']) ?></p>
<p class="destacado__meta">
<span>Del <?= fechaLegible($destacado['inicio']) ?> al <?= fechaLegible($destacado['fin']) ?></span>
<span><?= $destacado['puntos'] ?> puntos</span>
</p>
<a class="boton boton--principal" href="/reto.php?id=<?= $destacado['id'] ?>">Ver el reto</a>
</section>
<?php endif ?>

<div class="resumen-resultados">
<h2>Explora los retos</h2>
<nav class="orden" aria-label="Ordenar el catálogo">
<span class="orden__titulo">Ordenar por</span>
<?php foreach ($ordenes as $clave => $etiqueta): ?>
<a href="<?= escapar($enlace(['orden' => $clave])) ?>"<?= $orden === $clave ? ' aria-current="true"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
</nav>
</div>

<form method="get" action="/index.php" class="filtros">
<?php if ($orden !== 'cierre'): ?>
<input type="hidden" name="orden" value="<?= escapar($orden) ?>">
<?php endif ?>
<div class="campo">
<label for="q">Buscar por palabra</label>
<input id="q" name="q" value="<?= escapar($q) ?>" maxlength="160" placeholder="Ej. agua, residuos…">
</div>
<div class="campo">
<label for="category">Categoría</label>
<select id="category" name="category">
<option value="">Todas las categorías</option>
<?php foreach (categorias() as $opcion): ?>
<option value="<?= escapar($opcion) ?>" <?= $categoria === $opcion ? 'selected' : '' ?>><?= escapar($opcion) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="filtros__accion">
<button class="boton boton--principal" type="submit">Buscar retos</button>
</div>
</form>

<?php if ($hayFiltros): ?>
<div class="filtros-activos">
<span class="filtros-activos__titulo">Filtros activos</span>
<?php if ($q !== ''): ?>
<a class="chip" href="<?= escapar($enlace(['q' => null])) ?>">«<?= escapar($q) ?>»<span class="chip__quitar" aria-hidden="true">×</span><span class="visualmente-oculto">Quitar la búsqueda</span></a>
<?php endif ?>
<?php if ($categoria !== ''): ?>
<a class="chip" href="<?= escapar($enlace(['category' => null])) ?>"><?= escapar($categoria) ?><span class="chip__quitar" aria-hidden="true">×</span><span class="visualmente-oculto">Quitar el filtro de categoría</span></a>
<?php endif ?>
<a class="filtros-activos__limpiar" href="/index.php">Limpiar todo</a>
</div>
<?php endif ?>

<div class="resumen-resultados">
<p role="status"><?= $total === 1 ? '1 reto encontrado' : $total . ' retos encontrados' ?></p>
</div>

<?php if (!$resultados): ?>
<div class="vacio">
<h3>No encontramos retos</h3>
<p><?= escapar($motivoVacio) ?></p>
<?php if ($hayFiltros): ?>
<a class="boton boton--secundario" href="/index.php">Ver todos los retos</a>
<?php endif ?>
</div>
<?php endif ?>

<div class="lista-retos">
<?php foreach ($resultados as $reto): ?>
<?php $estado = estadoVisible($reto); ?>
<article class="reto">
<div class="reto__cabecera">
<div class="reto__etiquetas">
<span class="reto__categoria"><?= escapar($reto['categoria']) ?></span>
<span class="reto__estado reto__estado--<?= $estado['urgente'] ? 'urgente' : $estado['clave'] ?>"><?= escapar($estado['urgente'] ? $estado['mencion'] : $estado['etiqueta']) ?></span>
</div>
<p class="reto__puntos"><?= $reto['puntos'] ?> <span>pts</span></p>
</div>
<h3 class="reto__titulo"><a href="/reto.php?id=<?= $reto['id'] ?>"><?= escapar($reto['titulo']) ?></a></h3>
<p class="reto__descripcion"><?= escapar($reto['descripcion']) ?></p>
<div class="reto__pie">
<p class="reto__fechas"><time datetime="<?= escapar($reto['inicio']) ?>"><?= fechaLegible($reto['inicio']) ?></time> – <time datetime="<?= escapar($reto['fin']) ?>"><?= fechaLegible($reto['fin']) ?></time></p>
<span class="reto__enlace" aria-hidden="true">Ver reto</span>
</div>
</article>
<?php endforeach ?>
</div>
<?php pie(); ?>
