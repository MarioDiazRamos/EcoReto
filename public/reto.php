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
<section class="reto-detalle">
    <div class="reto-detalle__principal">
        <div class="reto-detalle__etiquetas">
            <span class="reto-detalle__categoria"><?= escapar($reto['categoria']) ?></span>
            <p class="estado estado--<?= $estado['clave'] ?>"><?= escapar($estado['etiqueta']) ?></p>
        </div>
        <h1><?= escapar($reto['titulo']) ?></h1>
        <p class="entradilla"><?= escapar($reto['descripcion']) ?></p>

        <div class="reto-detalle__seccion">
            <h2>¿Qué puedes compartir?</h2>
            <p class="reto-detalle__texto"><?= escapar($reto['evidencia']) ?></p>
        </div>

        <p class="reto-detalle__aviso"><?= escapar($avisoCuerpo) ?></p>
    </div>

    <aside class="panel-reto" aria-labelledby="resumen-reto">
        <h2 class="visualmente-oculto" id="resumen-reto">Resumen del reto</h2>
        <p class="puntos-destacados"><?= $reto['puntos'] ?> <span>puntos</span></p>
        <p class="meta">Solo después de aprobación.</p>
        <dl class="datos-plazo">
            <div><dt>Inicio</dt><dd><time datetime="<?= escapar($reto['inicio']) ?>"><?= fechaLegible($reto['inicio']) ?></time></dd></div>
            <div><dt>Cierre</dt><dd><time datetime="<?= escapar($reto['fin']) ?>"><?= fechaLegible($reto['fin']) ?></time></dd></div>
        </dl>
        <p class="panel-reto__nota"><?= escapar($notaPanel) ?></p>
        <div class="acciones acciones--apiladas">
            <?php if ($estado['clave'] === 'abierto'): ?>
            <a class="boton boton--principal boton--bloque" href="/participar.php?id=<?= $reto['id'] ?>">Registrar mi participación</a>
            <?php else: ?>
            <a class="boton boton--principal boton--bloque" href="/index.php">Ver retos abiertos</a>
            <?php endif ?>
            <a class="boton boton--secundario boton--bloque" href="/ranking.php">Ver ranking</a>
        </div>
    </aside>
</section>
<?php pie(); ?>
