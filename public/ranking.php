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
<p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">Crecer en comunidad</p>
<h1>Cada acción deja huella</h1>
<p class="mt-3 max-w-prose text-base leading-relaxed text-suave">
    El ranking se calcula con los puntos otorgados al aprobar evidencias.
    Una participación pendiente o rechazada aporta cero puntos.
</p>

<dl class="grid grid-cols-2 gap-px overflow-hidden rounded-xl border border-borde bg-borde sm:grid-cols-4 mt-5">
    <div class="min-w-0 bg-white p-3 sm:p-5">
        <dt class="text-xs font-bold tracking-wide text-suave uppercase">Participantes</dt>
        <dd class="mt-1 font-display text-3xl tabular-nums"><?= $estadisticas['participantes'] ?></dd>
    </div>
    <div class="min-w-0 bg-white p-3 sm:p-5">
        <dt class="text-xs font-bold tracking-wide text-suave uppercase">Retos activos</dt>
        <dd class="mt-1 font-display text-3xl tabular-nums"><?= $estadisticas['retos_activos'] ?></dd>
    </div>
    <div class="min-w-0 bg-white p-3 sm:p-5 [&_dd]:text-amber-900">
        <dt class="text-xs font-bold tracking-wide text-suave uppercase">Pendientes</dt>
        <dd class="mt-1 font-display text-3xl tabular-nums"><?= $estadisticas['pendientes'] ?></dd>
    </div>
    <div class="min-w-0 bg-white p-3 sm:p-5">
        <dt class="text-xs font-bold tracking-wide text-suave uppercase">Puntos otorgados</dt>
        <dd class="mt-1 font-display text-3xl tabular-nums"><?= $estadisticas['puntos_otorgados'] ?></dd>
    </div>
</dl>

<div class="mt-7 grid min-w-0 gap-6 xl:grid-cols-2">
    <section class="min-w-0 [&>p]:mt-1" aria-labelledby="ranking-personas">
        <h2 id="ranking-personas">Ranking por persona</h2>
        <p class="text-sm text-suave"><?= $estadisticas['aprobadas'] ?> evidencia(s) aprobada(s) en total.</p>

        <?php if ($personas === []): ?>
            <p class="rounded-xl border border-dashed border-slate-400 p-4 text-sm text-suave">
                Todavía no hay personas registradas. Crea cuentas de demostración con
                <code>php scripts/crear_usuarios_demo.php</code>.
            </p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto rounded-xl border border-borde bg-white">
                <table class="tabla">
                    <caption class="sr-only">Ranking por persona calculado con puntos aprobados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="text-right whitespace-nowrap tabular-nums">Aprobadas</th>
                            <th scope="col" class="text-right whitespace-nowrap tabular-nums">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($personas as $persona): ?>
                            <tr>
                                <th scope="row"><span class="mr-1.5 text-suave tabular-nums sm:mr-2"><?= $persona['posicion'] ?></span><?= escapar($persona['nombre_visible']) ?></th>
                                <td class="text-sm text-suave"><?= escapar($persona['grupo']) ?></td>
                                <td class="text-right whitespace-nowrap tabular-nums"><?= $persona['aprobadas'] ?>/<?= $persona['participaciones'] ?></td>
                                <td class="text-right whitespace-nowrap tabular-nums font-bold text-marca"><?= $persona['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>

    <section class="min-w-0 [&>p]:mt-1" aria-labelledby="ranking-grupos">
        <h2 id="ranking-grupos">Ranking por grupo</h2>
        <p class="text-sm text-suave">Suma de los puntos aprobados de cada integrante.</p>

        <?php if ($grupos === []): ?>
            <p class="rounded-xl border border-dashed border-slate-400 p-4 text-sm text-suave">
                Todavía no hay grupos con integrantes. El guion de demostración crea dos grupos de ejemplo.
            </p>
        <?php else: ?>
            <div class="mt-4 overflow-x-auto rounded-xl border border-borde bg-white">
                <table class="tabla">
                    <caption class="sr-only">Ranking por grupo calculado con puntos aprobados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="text-right whitespace-nowrap tabular-nums">Integrantes</th>
                            <th scope="col" class="text-right whitespace-nowrap tabular-nums">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupos as $grupo): ?>
                            <tr>
                                <th scope="row"><span class="mr-1.5 text-suave tabular-nums sm:mr-2"><?= $grupo['posicion'] ?></span><?= escapar($grupo['nombre']) ?></th>
                                <td class="text-right whitespace-nowrap tabular-nums"><?= $grupo['miembros'] ?></td>
                                <td class="text-right whitespace-nowrap tabular-nums font-bold text-marca"><?= $grupo['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>

<p class="border-s-2 border-borde ps-3 text-sm leading-relaxed text-suave mt-5">
    Regla del proyecto: pendiente = 0 puntos. Aprobar dos veces nunca duplica el puntaje porque cada participación
    tiene un único asiento de puntos.
</p>
<?php pie(); ?>
