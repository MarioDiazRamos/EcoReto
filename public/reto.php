<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/vista.php';
use function EcoReto\{encontrar,escapar,cabecera,pie,errorPagina,fechaLegible,estadoVisible,migas};
try { $reto = encontrar($_GET); } catch (InvalidArgumentException $e) { errorPagina(400, $e->getMessage()); }
if ($reto === null) { errorPagina(404, 'No existe un reto con ese identificador.'); }

$estado = estadoVisible($reto);
$avisoCuerpo = match ($estado['clave']) {
    'cerrado' => 'Las evidencias enviadas antes del cierre siguen su curso de revisión.',
    'proximo' => 'Cuando el reto abra podrás registrar tu evidencia.',
    default => 'La evidencia queda pendiente hasta que un moderador la revise.',
};
$notaPanel = $estado['detalle'];
if ($estado['clave'] === 'cerrado') {
    $notaPanel .= ' Ya no se pueden registrar evidencias.';
} elseif ($estado['clave'] === 'proximo') {
    $notaPanel .= ' Aún no puedes registrar evidencias.';
}

cabecera($reto['titulo'], 'retos');
?>
<?php migas([
    ['Retos', '/index.php'],
    [$reto['categoria'], '/index.php?' . http_build_query(['category' => $reto['categoria']])],
    [$reto['titulo'], null],
]) ?>
<section class="grid items-start gap-7 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
    <div class="min-w-0">
        <div class="mb-3 flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold tracking-wide text-marca uppercase"><?= escapar($reto['categoria']) ?></span>
            <p class="estado estado--<?= $estado['clave'] ?>"><?= escapar($estado['etiqueta']) ?></p>
        </div>
        <h1><?= escapar($reto['titulo']) ?></h1>
        <p class="mt-3 max-w-prose text-base leading-relaxed text-suave"><?= escapar($reto['descripcion']) ?></p>

        <div class="mt-6">
            <h2>¿Qué puedes compartir?</h2>
            <p class="mt-2 max-w-prose leading-relaxed text-suave"><?= escapar($reto['evidencia']) ?></p>
        </div>

        <p class="mt-6 border-s-2 border-amber-700 ps-3 text-sm text-suave"><?= escapar($avisoCuerpo) ?></p>
    </div>

    <aside class="grid gap-3 rounded-xl border border-borde bg-white p-5 sm:p-6" aria-labelledby="resumen-reto">
        <h2 class="sr-only" id="resumen-reto">Resumen del reto</h2>
        <p class="font-display text-4xl leading-none text-marca [&_span]:font-sans [&_span]:text-base"><?= $reto['puntos'] ?> <span>puntos</span></p>
        <p class="text-sm text-suave">Solo después de aprobación.</p>
        <dl class="grid gap-2 border-y border-borde py-3 [&_div]:flex [&_div]:flex-wrap [&_div]:justify-between [&_div]:gap-1 [&_dt]:text-sm [&_dt]:text-suave [&_dd]:text-sm [&_dd]:font-semibold">
            <div><dt>Inicio</dt><dd><time datetime="<?= escapar($reto['inicio']) ?>"><?= fechaLegible($reto['inicio']) ?></time></dd></div>
            <div><dt>Cierre</dt><dd><time datetime="<?= escapar($reto['fin']) ?>"><?= fechaLegible($reto['fin']) ?></time></dd></div>
        </dl>
        <p class="text-sm text-suave"><?= escapar($notaPanel) ?></p>
        <div class="flex flex-wrap items-center gap-3 flex-col">
            <?php if ($estado['clave'] === 'abierto'): ?>
            <a class="boton boton--principal w-full" href="/participar.php?id=<?= $reto['id'] ?>">Registrar mi participación</a>
            <?php else: ?>
            <a class="boton boton--principal w-full" href="/index.php">Ver retos abiertos</a>
            <?php endif ?>
            <a class="boton boton--secundario w-full" href="/ranking.php">Ver ranking</a>
        </div>
    </aside>
</section>
<?php pie(); ?>
