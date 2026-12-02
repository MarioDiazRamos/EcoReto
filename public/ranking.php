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
<p class="antetitulo">Crecer en comunidad</p>
<h1>Cada acción deja huella</h1>
<p class="entradilla">
    El ranking se calcula con los puntos otorgados al aprobar evidencias.
    Una participación pendiente o rechazada aporta cero puntos.
</p>

<dl class="cifras separado">
    <div class="cifra">
        <dt class="cifra__etiqueta">Participantes</dt>
        <dd class="cifra__valor"><?= $estadisticas['participantes'] ?></dd>
    </div>
    <div class="cifra">
        <dt class="cifra__etiqueta">Retos activos</dt>
        <dd class="cifra__valor"><?= $estadisticas['retos_activos'] ?></dd>
    </div>
    <div class="cifra cifra--atencion">
        <dt class="cifra__etiqueta">Pendientes</dt>
        <dd class="cifra__valor"><?= $estadisticas['pendientes'] ?></dd>
    </div>
    <div class="cifra">
        <dt class="cifra__etiqueta">Puntos otorgados</dt>
        <dd class="cifra__valor"><?= $estadisticas['puntos_otorgados'] ?></dd>
    </div>
</dl>

<div class="ranking">
    <section class="ranking__bloque" aria-labelledby="ranking-personas">
        <h2 id="ranking-personas">Ranking por persona</h2>
        <p class="meta"><?= $estadisticas['aprobadas'] ?> evidencia(s) aprobada(s) en total.</p>

        <?php if ($personas === []): ?>
            <p class="ranking__vacio">
                Todavía no hay personas registradas. Crea cuentas de demostración con
                <code>php scripts/crear_usuarios_demo.php</code>.
            </p>
        <?php else: ?>
            <div class="tabla-envoltura">
                <table class="tabla">
                    <caption class="visualmente-oculto">Ranking por persona calculado con puntos aprobados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Nombre</th>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="num">Aprobadas</th>
                            <th scope="col" class="num">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($personas as $persona): ?>
                            <tr>
                                <th scope="row"><span class="tabla__pos"><?= $persona['posicion'] ?></span><?= escapar($persona['nombre_visible']) ?></th>
                                <td class="meta"><?= escapar($persona['grupo']) ?></td>
                                <td class="num"><?= $persona['aprobadas'] ?>/<?= $persona['participaciones'] ?></td>
                                <td class="num num--puntos"><?= $persona['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>

    <section class="ranking__bloque" aria-labelledby="ranking-grupos">
        <h2 id="ranking-grupos">Ranking por grupo</h2>
        <p class="meta">Suma de los puntos aprobados de cada integrante.</p>

        <?php if ($grupos === []): ?>
            <p class="ranking__vacio">
                Todavía no hay grupos con integrantes. El guion de demostración crea dos grupos de ejemplo.
            </p>
        <?php else: ?>
            <div class="tabla-envoltura">
                <table class="tabla">
                    <caption class="visualmente-oculto">Ranking por grupo calculado con puntos aprobados</caption>
                    <thead>
                        <tr>
                            <th scope="col">Grupo</th>
                            <th scope="col" class="num">Integrantes</th>
                            <th scope="col" class="num">Puntos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grupos as $grupo): ?>
                            <tr>
                                <th scope="row"><span class="tabla__pos"><?= $grupo['posicion'] ?></span><?= escapar($grupo['nombre']) ?></th>
                                <td class="num"><?= $grupo['miembros'] ?></td>
                                <td class="num num--puntos"><?= $grupo['puntos'] ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </section>
</div>

<p class="nota separado">
    Regla del proyecto: pendiente = 0 puntos. Aprobar dos veces nunca duplica el puntaje porque cada participación
    tiene un único asiento de puntos.
</p>
<?php pie(); ?>
