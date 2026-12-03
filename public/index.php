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
<section class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
<div class="min-w-0">
<p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">Tu siguiente paso cuenta</p>
<h1 class="max-w-3xl text-[clamp(2.25rem,4.7vw,4rem)] leading-[1.08]">Cambia un hábito.<br>Inspira a tu comunidad.</h1>
<p class="mt-3 max-w-prose text-base leading-relaxed text-suave">Encuentra un reto, comparte tu experiencia y construye un impacto que podamos ver juntos.</p>
</div>
<aside class="rounded-xl bg-tinta p-5 text-white sm:p-6" aria-labelledby="como-funciona">
<h2 class="font-sans text-xs font-bold tracking-[.15em] text-acento uppercase" id="como-funciona">Cómo funciona</h2>
<ol class="mt-2 list-decimal divide-y divide-white/20 ps-5 marker:font-bold marker:text-acento">
<li class="py-2.5 ps-2 text-sm">Elige una acción</li>
<li class="py-2.5 ps-2 text-sm">Describe tu participación</li>
<li class="py-2.5 ps-2 text-sm">Espera la validación</li>
</ol>
<p class="mt-3 text-sm leading-relaxed text-white/85">Los puntos se otorgan únicamente después de aprobar la evidencia.</p>
</aside>
</section>

<?php if ($destacado !== null): ?>
<?php $estadoDestacado = estadoVisible($destacado); ?>
<section class="relative my-8 rounded-xl bg-niebla p-5 sm:p-7 lg:pe-44" aria-labelledby="destacado-titulo">
<p class="mb-2 text-xs font-bold tracking-wide text-amber-950 uppercase"><?= escapar($estadoDestacado['urgente'] ? $estadoDestacado['mencion'] : $estadoDestacado['etiqueta']) ?> · <?= escapar($destacado['categoria']) ?></p>
<h2 class="[&_a:hover]:underline [&_a:hover]:underline-offset-4" id="destacado-titulo"><a href="/reto.php?id=<?= $destacado['id'] ?>"><?= escapar($destacado['titulo']) ?></a></h2>
<p class="mt-2 max-w-prose text-suave"><?= escapar($destacado['descripcion']) ?></p>
<p class="mt-4 mb-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-suave">
<span>Del <?= fechaLegible($destacado['inicio']) ?> al <?= fechaLegible($destacado['fin']) ?></span>
<span><?= $destacado['puntos'] ?> puntos</span>
</p>
<a class="boton boton--principal lg:absolute lg:end-7 lg:top-1/2 lg:-translate-y-1/2" href="/reto.php?id=<?= $destacado['id'] ?>">Ver el reto</a>
</section>
<?php endif ?>

<div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-borde py-3">
<h2>Explora los retos</h2>
<nav class="orden flex flex-wrap items-center gap-2 text-sm" aria-label="Ordenar el catálogo">
<span class="text-suave">Ordenar por</span>
<?php foreach ($ordenes as $clave => $etiqueta): ?>
<a href="<?= escapar($enlace(['orden' => $clave])) ?>"<?= $orden === $clave ? ' aria-current="true"' : '' ?>><?= $etiqueta ?></a>
<?php endforeach ?>
</nav>
</div>

<form method="get" action="/index.php" class="grid gap-3 border-b border-borde py-4 sm:grid-cols-[minmax(0,1fr)_minmax(10rem,16rem)_auto] sm:items-end">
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
<div class="[&_button]:w-full sm:[&_button]:w-auto">
<button class="boton boton--principal" type="submit">Buscar retos</button>
</div>
</form>

<?php if ($hayFiltros): ?>
<div class="flex flex-wrap items-center gap-2 py-2">
<span class="text-xs font-bold tracking-wide text-suave uppercase">Filtros activos</span>
<?php if ($q !== ''): ?>
<a class="chip" href="<?= escapar($enlace(['q' => null])) ?>">«<?= escapar($q) ?>»<span class="text-lg leading-none" aria-hidden="true">×</span><span class="sr-only">Quitar la búsqueda</span></a>
<?php endif ?>
<?php if ($categoria !== ''): ?>
<a class="chip" href="<?= escapar($enlace(['category' => null])) ?>"><?= escapar($categoria) ?><span class="text-lg leading-none" aria-hidden="true">×</span><span class="sr-only">Quitar el filtro de categoría</span></a>
<?php endif ?>
<a class="text-sm font-semibold underline underline-offset-4" href="/index.php">Limpiar todo</a>
</div>
<?php endif ?>

<div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-borde py-3">
<p role="status"><?= $total === 1 ? '1 reto encontrado' : $total . ' retos encontrados' ?></p>
</div>

<?php if (!$resultados): ?>
<div class="grid justify-items-start gap-3 rounded-xl border border-dashed border-slate-400 p-5 text-suave sm:p-7">
<h3>No encontramos retos</h3>
<p><?= escapar($motivoVacio) ?></p>
<?php if ($hayFiltros): ?>
<a class="boton boton--secundario" href="/index.php">Ver todos los retos</a>
<?php endif ?>
</div>
<?php endif ?>

<div id="catalogo-retos" class="grid gap-3 pt-3">
<?php foreach ($resultados as $reto): ?>
<?php $estado = estadoVisible($reto); ?>
<article class="relative rounded-xl border border-borde bg-white p-4 transition-colors focus-within:border-marca hover:border-marca hover:bg-niebla/40 motion-reduce:transition-none sm:p-5">
<div class="flex flex-wrap items-start justify-between gap-2">
<div class="flex flex-wrap items-center gap-2">
<span class="text-xs font-bold tracking-wide text-marca uppercase"><?= escapar($reto['categoria']) ?></span>
<span data-estado-reto="<?= escapar($estado['clave']) ?>" class="text-xs font-bold text-suave reto__estado--<?= $estado['urgente'] ? 'urgente' : $estado['clave'] ?>"><?= escapar($estado['urgente'] ? $estado['mencion'] : $estado['etiqueta']) ?></span>
</div>
<p class="whitespace-nowrap text-sm font-bold text-marca"><?= $reto['puntos'] ?> <span>pts</span></p>
</div>
<h3 class="mt-2 [&_a]:after:absolute [&_a]:after:inset-0 [&_a]:after:content-[''] [&_a:hover]:underline [&_a:hover]:underline-offset-4"><a href="/reto.php?id=<?= $reto['id'] ?>"><?= escapar($reto['titulo']) ?></a></h3>
<p class="mt-1 max-w-prose leading-relaxed text-suave"><?= escapar($reto['descripcion']) ?></p>
<div class="mt-4 flex flex-wrap items-center justify-between gap-2">
<p class="text-sm text-suave"><time datetime="<?= escapar($reto['inicio']) ?>"><?= fechaLegible($reto['inicio']) ?></time> – <time datetime="<?= escapar($reto['fin']) ?>"><?= fechaLegible($reto['fin']) ?></time></p>
<span class="text-sm font-bold text-marca after:ms-1 after:content-['→']" aria-hidden="true">Ver reto</span>
</div>
</article>
<?php endforeach ?>
</div>
<?php pie(); ?>
