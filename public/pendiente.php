<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/participaciones.php';

use function EcoReto\{
    cabecera,
    pie,
    escapar,
    errorPagina,
    abrirBaseDatos,
    iniciarSesion,
    listarParticipaciones,
    obtenerParticipacion
};

iniciarSesion();

// Obtener la sesión del usuario
$cuenta = $_SESSION['cuenta'] ?? null;

$autenticado = is_array($cuenta)
    && isset($cuenta['participante_id'])
    && is_int($cuenta['participante_id'])
    && $cuenta['participante_id'] > 0;

// Si viene un ID, consultaremos solo esa participación
$participacionId = null;

if (array_key_exists('id', $_GET)) {
    $valor = $_GET['id'];

    if (
        !is_string($valor)
        || preg_match('/^[1-9][0-9]{0,8}$/D', $valor) !== 1
    ) {
        errorPagina(
            400,
            'Identificador de participación inválido.'
        );
    }

    $participacionId = (int) $valor;
}

// Lista que se mostrará en la página
$participaciones = [];

if ($autenticado) {

    $db = abrirBaseDatos();

    if ($participacionId !== null) {

        // Consultar únicamente participaciones propias
        $detalle = obtenerParticipacion(
            $db,
            $participacionId,
            $cuenta['participante_id']
        );

        if ($detalle === null) {
            errorPagina(
                404,
                'No encontramos esa participación.'
            );
        }

        $participaciones = [$detalle];

    } else {

        // Consultar el historial del usuario
        $participaciones = listarParticipaciones(
            $db,
            $cuenta['participante_id']
        );
    }
}

cabecera('Mis participaciones', 'pendiente');
?>

<section class="mx-auto max-w-3xl">

    <p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">
        Tu avance en EcoReto
    </p>

    <h1>
        <?= $participacionId !== null
            ? 'Detalle de participación'
            : 'Mis participaciones' ?>
    </h1>

    <p class="mt-3 max-w-prose text-base leading-relaxed text-suave">
        Consulta tus evidencias y el estado de su revisión.
    </p>

    <?php if (!$autenticado): ?>

        <!-- Usuario sin sesión -->
        <div class="aviso aviso--atencion mt-5">

            <span class="font-bold">
                Inicia sesión para consultar tus participaciones.
            </span>

            <p>
                Tus evidencias son privadas y solo se muestran
                en tu cuenta.
            </p>

            <p class="mt-5">
                <a href="/login.php" class="boton boton--principal">
                    Iniciar sesión
                </a>
            </p>

        </div>

    <?php elseif ($participaciones === []): ?>

        <!-- Usuario sin participaciones -->
        <div class="grid justify-items-start gap-3 rounded-xl border border-dashed border-slate-400 p-5 text-suave sm:p-7 mt-5">

            <h2>
                Todavía no tienes participaciones
            </h2>

            <p>
                Elige un reto y registra tu primera evidencia. Mientras esperas
                la revisión, aparecerá aquí como <strong>pendiente</strong> y no
                sumará puntos hasta que un moderador la apruebe.
            </p>

            <a href="/participar.php" class="boton boton--principal">
                Registrar participación
            </a>

        </div>

    <?php else: ?>

        <!-- Mostrar las participaciones guardadas -->
        <p class="text-sm text-suave mt-5">
            <?= count($participaciones) ?>
            participación(es) encontrada(s).
        </p>

        <?php if ($participacionId === null): ?>
            <dl class="mt-3 grid gap-3 rounded-lg border border-borde p-3 sm:grid-cols-3 [&_dd]:mt-1 [&_dd]:text-sm [&_dd]:text-suave">
                <div>
                    <dt><span class="estado estado--pendiente">Pendiente</span></dt>
                    <dd>Espera la revisión de un moderador; todavía no suma puntos.</dd>
                </div>
                <div>
                    <dt><span class="estado estado--aprobada">Aprobada</span></dt>
                    <dd>La evidencia fue aceptada y los puntos ya están en tu cuenta.</dd>
                </div>
                <div>
                    <dt><span class="estado estado--rechazada">Rechazada</span></dt>
                    <dd>La revisión no la aceptó; el motivo aparece cuando se escribió.</dd>
                </div>
            </dl>
        <?php endif ?>

        <div class="mt-5 grid gap-4">

            <?php foreach ($participaciones as $participacion): ?>

                <?php
                $estado = $participacion['estado'];

                // Etiqueta del estado
                $etiqueta = match ($estado) {
                    'pendiente' => 'Pendiente',
                    'aprobada' => 'Aprobada',
                    'rechazada' => 'Rechazada',
                    default => 'Desconocido',
                };

                // Tratamiento del estado; el texto siempre lo acompaña
                $claseEstado = match ($estado) {
                    'pendiente' => 'pendiente',
                    'aprobada' => 'aprobada',
                    'rechazada' => 'rechazada',
                    default => 'cerrado',
                };
                ?>

                <article class="grid gap-3 rounded-xl border border-borde bg-white p-4 sm:p-6">

                    <div class="flex flex-wrap items-start justify-between gap-2">

                        <h2 class="min-w-0 wrap-anywhere">
                            <?= escapar($participacion['reto_titulo']) ?>
                        </h2>

                        <p class="estado estado--<?= $claseEstado ?>">
                            <?= $etiqueta ?>
                        </p>

                    </div>

                    <p class="flex flex-wrap gap-x-3 gap-y-1 text-sm text-suave">
                        <span>Participación #<?= $participacion['id'] ?></span>
                        <span>Registrada: <?= escapar($participacion['creada_en']) ?> UTC</span>
                    </p>

                    <div class="rounded-lg bg-niebla p-3">
                        <span class="text-xs font-bold tracking-wide text-suave uppercase">Evidencia enviada</span>
                        <p class="mt-1 whitespace-pre-wrap wrap-anywhere"><?= escapar($participacion['evidencia_textual']) ?></p>
                    </div>

                    <div class="grid gap-1 text-sm">
                        <p>Puntos otorgados: <?= (int) $participacion['puntos_otorgados'] ?></p>
                        <?php if (($participacion['motivo'] ?? '') !== ''): ?>
                            <p class="wrap-anywhere text-suave">Motivo de la revisión: <?= escapar($participacion['motivo']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($participacionId === null): ?>

                        <p class="border-t border-borde pt-2">
                            <a href="/pendiente.php?id=<?= $participacion['id'] ?>" class="boton boton--texto">
                                Ver detalle
                            </a>
                        </p>

                    <?php endif; ?>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <!-- Enlaces de navegación -->
    <div class="flex flex-wrap items-center gap-3 mt-5">

        <?php if ($participacionId !== null): ?>

            <a href="/pendiente.php" class="boton boton--secundario">
                Volver a mis participaciones
            </a>

        <?php endif; ?>

        <a href="/index.php" class="boton boton--secundario">
            Explorar otros retos
        </a>

    </div>

</section>

<?php pie(); ?>
