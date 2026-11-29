<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/vista.php';
use function EcoReto\{encontrar,escapar,cabecera,pie,errorPagina};
try { $reto = encontrar($_GET); } catch (InvalidArgumentException $e) { errorPagina(400, $e->getMessage()); }
if ($reto === null) { errorPagina(404, 'No existe un reto con ese identificador.'); }

$zona = new DateTimeZone('America/Mexico_City');
$hoy = (new DateTimeImmutable('now', $zona))->format('Y-m-d');
if ($hoy < $reto['inicio']) {
    $estado = 'Próximamente';
    $claseEstado = 'bg-sky-100 text-sky-900';
    $detalleEstado = 'El reto abre el ' . $reto['inicio'] . '.';
} elseif ($hoy > $reto['fin']) {
    $estado = 'Cerrado';
    $claseEstado = 'bg-stone-200 text-stone-700';
    $detalleEstado = 'El plazo terminó el ' . $reto['fin'] . '.';
} else {
    $estado = 'Abierto';
    $claseEstado = 'bg-emerald-100 text-emerald-900';
    $detalleEstado = 'Puedes registrar tu evidencia hasta el ' . $reto['fin'] . '.';
}
cabecera($reto['titulo'], 'retos');
?>
<a href="/index.php" class="text-emerald-800 underline">← Todos los retos</a>
<section class="mt-8 grid md:grid-cols-3 gap-8">
    <div class="md:col-span-2">
        <div class="flex flex-wrap items-center gap-3">
            <p class="font-bold text-emerald-700"><?= escapar($reto['categoria']) ?></p>
            <span class="rounded-full px-3 py-1 text-sm font-bold <?= $claseEstado ?>"><?= $estado ?></span>
        </div>
        <h1 class="mt-3 text-4xl md:text-5xl font-bold text-emerald-950"><?= escapar($reto['titulo']) ?></h1>
        <p class="mt-6 text-lg text-stone-600"><?= escapar($reto['descripcion']) ?></p>
        <h2 class="mt-8 text-xl font-bold">¿Qué puedes compartir?</h2>
        <p class="mt-3"><?= escapar($reto['evidencia']) ?></p>
        <p class="mt-8 text-sm text-stone-500"><?= escapar($detalleEstado) ?> La evidencia queda pendiente hasta que un moderador la revise.</p>
    </div>
    <aside class="rounded-3xl bg-white border border-stone-200 p-7 h-fit">
        <p class="text-4xl font-bold text-emerald-900"><?= $reto['puntos'] ?> <span class="text-base">puntos</span></p>
        <p class="mt-2 text-sm text-stone-600">Solo después de aprobación.</p>
        <dl class="mt-6 space-y-3">
            <div><dt class="font-bold">Inicio</dt><dd><time datetime="<?= escapar($reto['inicio']) ?>"><?= escapar($reto['inicio']) ?></time></dd></div>
            <div><dt class="font-bold">Cierre</dt><dd><time datetime="<?= escapar($reto['fin']) ?>"><?= escapar($reto['fin']) ?></time></dd></div>
        </dl>
        <a href="/participar.php?id=<?= $reto['id'] ?>" class="block text-center mt-6 rounded-xl bg-emerald-900 text-white px-4 py-3 font-bold">Registrar mi participación</a>
        <a href="/ranking.php" class="block text-center mt-3 rounded-xl border border-emerald-900 px-4 py-3 font-bold text-emerald-900">Ver ranking</a>
    </aside>
</section>
<?php pie(); ?>
