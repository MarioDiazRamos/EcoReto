<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/ranking.php';

use function EcoReto\{
    abrirBaseDatos,
    cabecera,
    escapar,
    estadisticasRanking,
    pie,
    rankingGrupos,
    rankingPersonas
};

$db = abrirBaseDatos();
$personas = rankingPersonas($db);
$grupos = rankingGrupos($db);
$estadisticas = estadisticasRanking($db);

cabecera('Ranking y estadísticas', 'ranking');
?>
<p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Crecer en comunidad</p>
<h1 class="mt-3 text-4xl font-bold text-emerald-950">Cada acción deja huella</h1>
<p class="mt-5 max-w-2xl text-stone-600">
    El ranking se calcula con los puntos otorgados al aprobar evidencias.
    Una participación pendiente o rechazada aporta cero puntos.
</p>

<div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="rounded-2xl border border-stone-200 bg-white p-5">
        <p class="text-sm text-stone-500">Participantes</p>
        <p class="mt-1 text-3xl font-bold text-emerald-950"><?= $estadisticas['participantes'] ?></p>
    </div>
    <div class="rounded-2xl border border-stone-200 bg-white p-5">
        <p class="text-sm text-stone-500">Retos activos</p>
        <p class="mt-1 text-3xl font-bold text-emerald-950"><?= $estadisticas['retos_activos'] ?></p>
    </div>
    <div class="rounded-2xl border border-stone-200 bg-white p-5">
        <p class="text-sm text-stone-500">Pendientes</p>
        <p class="mt-1 text-3xl font-bold text-amber-800"><?= $estadisticas['pendientes'] ?></p>
    </div>
    <div class="rounded-2xl border border-stone-200 bg-white p-5">
        <p class="text-sm text-stone-500">Puntos otorgados</p>
        <p class="mt-1 text-3xl font-bold text-emerald-900"><?= $estadisticas['puntos_otorgados'] ?></p>
    </div>
</div>

<div class="mt-8 grid lg:grid-cols-2 gap-6">
    <section class="rounded-2xl border border-stone-200 bg-white p-6" aria-labelledby="ranking-personas">
        <h2 id="ranking-personas" class="text-xl font-bold text-emerald-950">Ranking por persona</h2>
        <p class="mt-1 text-sm text-stone-500"><?= $estadisticas['aprobadas'] ?> evidencia(s) aprobada(s) en total.</p>

        <?php if ($personas === []): ?>
            <p class="mt-4 rounded-xl border border-dashed border-stone-300 p-6 text-center text-stone-600">
                Todavía no hay personas registradas. Crea cuentas de demostración con
                <code class="rounded bg-stone-100 px-1">php scripts/crear_usuarios_demo.php</code>.
            </p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left">
                    <caption class="sr-only">Ranking por persona calculado con puntos aprobados</caption>
                    <thead>
                        <tr class="text-sm text-stone-500">
                            <th scope="col" class="py-3">Pos.</th>
                            <th scope="col">Nombre</th>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="text-right">Aprobadas</th>
                            <th scope="col" class="text-right">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($personas as $persona): ?>
                            <tr class="border-t border-stone-100">
                                <td class="py-3 font-bold"><?= $persona['posicion'] ?></td>
                                <th scope="row" class="font-medium"><?= escapar($persona['nombre_visible']) ?></th>
                                <td class="text-sm text-stone-600"><?= escapar($persona['grupo']) ?></td>
                                <td class="text-right"><?= $persona['aprobadas'] ?>/<?= $persona['participaciones'] ?></td>
                                <td class="text-right font-bold text-emerald-800"><?= $persona['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>

    <section class="rounded-2xl border border-stone-200 bg-white p-6" aria-labelledby="ranking-grupos">
        <h2 id="ranking-grupos" class="text-xl font-bold text-emerald-950">Ranking por grupo</h2>
        <p class="mt-1 text-sm text-stone-500">Suma de los puntos aprobados de cada integrante.</p>

        <?php if ($grupos === []): ?>
            <p class="mt-4 rounded-xl border border-dashed border-stone-300 p-6 text-center text-stone-600">
                Todavía no hay grupos con integrantes. El guion de demostración crea dos grupos de ejemplo.
            </p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left">
                    <caption class="sr-only">Ranking por grupo calculado con puntos aprobados</caption>
                    <thead>
                        <tr class="text-sm text-stone-500">
                            <th scope="col" class="py-3">Pos.</th>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="text-right">Integrantes</th>
                            <th scope="col" class="text-right">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupos as $grupo): ?>
                            <tr class="border-t border-stone-100">
                                <td class="py-3 font-bold"><?= $grupo['posicion'] ?></td>
                                <th scope="row" class="font-medium"><?= escapar($grupo['nombre']) ?></th>
                                <td class="text-right"><?= $grupo['miembros'] ?></td>
                                <td class="text-right font-bold text-emerald-800"><?= $grupo['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>

<p class="mt-6 rounded-xl bg-emerald-50 p-4 text-emerald-900">
    Regla del proyecto: pendiente = 0 puntos. Aprobar dos veces nunca duplica el puntaje porque cada participación
    tiene un único asiento de puntos.
</p>
<?php pie(); ?>
