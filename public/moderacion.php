<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/moderacion.php';

use function EcoReto\{
    abrirBaseDatos,
    accesoDenegado,
    cabecera,
    escapar,
    iniciarSesion,
    pendientesDeRevision,
    pie,
    revisarParticipacion
};

iniciarSesion();

$cuenta = $_SESSION['cuenta'] ?? null;

if (!is_array($cuenta) || !isset($cuenta['participante_id'])) {
    header('Location: /login.php', true, 303);
    exit;
}

if (($cuenta['rol'] ?? '') !== 'moderador') {
    accesoDenegado('Solo los moderadores pueden revisar evidencias.');
}
if (($cuenta['debe_cambiar_clave'] ?? false) === true) {
    header('Location: /login.php?cambiar=1', true, 303);
    exit;
}

$db = abrirBaseDatos();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        $error = 'Recarga la página y vuelve a intentarlo.';
    } elseif (isset($_POST['revisar'])) {
        $id = filter_input(INPUT_POST, 'participacion_id', FILTER_VALIDATE_INT);
        $decision = $_POST['decision'] ?? null;
        $motivo = $_POST['motivo'] ?? '';

        try {
            if (!is_int($id) || $id < 1 || !is_string($decision) || !is_string($motivo)) {
                throw new InvalidArgumentException('Revisa los datos de la participación.');
            }

            revisarParticipacion($db, $id, (int) $cuenta['participante_id'], $decision, $motivo);
            $_SESSION['revision'] = 'Participación #' . $id . ' ' . $decision . '.';
            header('Location: /moderacion.php', true, 303);
            exit;
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $error = $e->getMessage();
        } catch (DomainException $e) {
            http_response_code(409);
            $error = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(500);
            $error = 'No se pudo completar la revisión. La participación sigue pendiente.';
        }
    } else {
        http_response_code(422);
        $error = 'Acción no reconocida.';
    }
}

$pendientesTodos = pendientesDeRevision($db, (int) $cuenta['participante_id']);

// Filtro y orden sólo de presentación: la consulta y las decisiones no cambian.
$retosPendientes = [];
foreach ($pendientesTodos as $fila) {
    $idReto = (int) $fila['reto_id'];
    $retosPendientes[$idReto] ??= ['titulo' => $fila['titulo'], 'total' => 0];
    $retosPendientes[$idReto]['total']++;
}

$filtroReto = (isset($_GET['reto']) && is_string($_GET['reto'])
    && preg_match('/^[1-9][0-9]{0,8}$/D', $_GET['reto']) === 1)
    ? (int) $_GET['reto']
    : 0;
$ordenRevision = (($_GET['orden'] ?? '') === 'recientes') ? 'recientes' : 'antiguas';

$pendientes = $filtroReto > 0
    ? array_values(array_filter($pendientesTodos, static fn (array $fila): bool => (int) $fila['reto_id'] === $filtroReto))
    : $pendientesTodos;
if ($ordenRevision === 'recientes') {
    $pendientes = array_reverse($pendientes);
}

$enlaceRevision = static function (array $cambios) use ($filtroReto, $ordenRevision): string {
    $parametros = [];
    if ($filtroReto > 0) { $parametros['reto'] = $filtroReto; }
    if ($ordenRevision === 'recientes') { $parametros['orden'] = 'recientes'; }
    foreach ($cambios as $clave => $valor) {
        if ($valor === null || $valor === '' || $valor === 0) {
            unset($parametros[$clave]);
        } else {
            $parametros[$clave] = $valor;
        }
    }
    return '/moderacion.php' . ($parametros === [] ? '' : '?' . http_build_query($parametros));
};

cabecera('Moderación', 'moderacion');
?>
<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1>Panel de moderación</h1>
        <p class="mt-3 max-w-prose text-base leading-relaxed text-suave">Sesión de <?= escapar((string) $cuenta['usuario']) ?>. Revisa evidencias y decide si otorgan puntos.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="/admin_retos.php" class="boton boton--principal">Administrar retos</a>
        <a href="/index.php" class="boton boton--secundario">Ir al catálogo</a>
    </div>
</div>

<?php if (isset($_SESSION['revision'])): ?>
    <p role="status" class="aviso aviso--exito mt-5"><?= escapar((string) $_SESSION['revision']) ?></p>
    <?php unset($_SESSION['revision']); ?>
<?php endif ?>
<?php if ($error !== ''): ?>
    <p role="alert" class="aviso aviso--error mt-5"><?= escapar($error) ?></p>
<?php endif ?>

<section class="mt-5" aria-labelledby="pendientes">
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-borde py-3">
        <h2 id="pendientes">Participaciones pendientes</h2>
        <p class="w-fit rounded-full bg-niebla px-3 py-1 text-xs font-bold bg-amber-100 text-amber-950"><?= $filtroReto > 0 ? count($pendientes) . ' de ' . count($pendientesTodos) : count($pendientes) ?> por revisar</p>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-2 py-2">
        <?php if (count($retosPendientes) > 1 || $filtroReto > 0): ?>
        <div class="flex flex-wrap items-center gap-2 py-2">
            <span class="text-xs font-bold tracking-wide text-suave uppercase">Filtrar por reto</span>
            <a class="chip" href="<?= escapar($enlaceRevision(['reto' => null])) ?>"<?= $filtroReto === 0 ? ' aria-current="true"' : '' ?>>Todos (<?= count($pendientesTodos) ?>)</a>
            <?php foreach ($retosPendientes as $idReto => $datos): ?>
            <a class="chip" href="<?= escapar($enlaceRevision(['reto' => $idReto])) ?>"<?= $filtroReto === $idReto ? ' aria-current="true"' : '' ?>><?= escapar($datos['titulo']) ?> (<?= $datos['total'] ?>)</a>
            <?php endforeach ?>
        </div>
        <?php endif ?>
        <a class="text-sm font-semibold underline underline-offset-4" href="<?= escapar($enlaceRevision(['orden' => $ordenRevision === 'recientes' ? null : 'recientes'])) ?>">
            <?= $ordenRevision === 'recientes' ? 'Ver las más antiguas primero' : 'Ver las más recientes primero' ?>
        </a>
    </div>

    <?php if ($pendientes === []): ?>
        <p class="grid justify-items-start gap-3 rounded-xl border border-dashed border-slate-400 p-5 text-suave sm:p-7"><?= $filtroReto > 0 ? 'No hay participaciones pendientes de este reto.' : 'No hay participaciones pendientes que puedas revisar.' ?></p>
    <?php endif ?>

    <div class="mt-5 grid gap-4">
        <?php foreach ($pendientes as $participacion): ?>
            <article class="grid gap-4 rounded-xl border border-borde bg-white p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="wrap-anywhere"><?= escapar($participacion['titulo']) ?></h3>
                        <p class="mt-1 flex flex-wrap gap-2 text-sm text-suave">
                            <span><?= escapar($participacion['nombre_visible']) ?></span>
                            <span>Participación #<?= (int) $participacion['id'] ?></span>
                            <span><?= (int) $participacion['puntos'] ?> puntos si se aprueba</span>
                        </p>
                    </div>
                </div>

                <div class="rounded-lg bg-niebla p-3">
                    <span class="text-xs font-bold tracking-wide text-suave uppercase">Evidencia enviada</span>
                    <p class="mt-1 whitespace-pre-wrap wrap-anywhere"><?= escapar($participacion['evidencia_textual']) ?></p>
                </div>

                <form method="post" class="grid gap-3 rounded-lg border border-borde p-3">
                    <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                    <input type="hidden" name="revisar" value="1">
                    <input type="hidden" name="participacion_id" value="<?= (int) $participacion['id'] ?>">
                    <p class="text-sm font-bold">Decisión</p>
                    <div class="campo">
                        <label for="motivo-<?= (int) $participacion['id'] ?>">Motivo de la decisión (opcional)</label>
                        <textarea id="motivo-<?= (int) $participacion['id'] ?>" name="motivo" maxlength="1000" rows="2"></textarea>
                        <p class="text-sm text-suave">Si lo escribes, la persona lo verá junto a su evidencia.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 mt-1">
                        <button class="boton boton--principal w-full" name="decision" value="aprobada" type="submit">Aprobar y otorgar puntos</button>
                    </div>
                    <div class="border-t border-borde pt-3">
                        <button class="boton boton--peligro w-full" name="decision" value="rechazada" type="submit">Rechazar</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<p class="border-s-2 border-borde ps-3 text-sm leading-relaxed text-suave mt-5">
    Regla del proyecto: una participación pendiente o rechazada aporta cero puntos. La aprobación otorga los puntos una sola vez.
</p>
<?php pie(); ?>
