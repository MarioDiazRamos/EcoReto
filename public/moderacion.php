<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/moderacion.php';

use function EcoReto\{
    abrirBaseDatos,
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
    http_response_code(403);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Acceso denegado</title>'
        . '<body style="font-family: sans-serif; padding: 2rem">'
        . '<h1>Acceso denegado</h1>'
        . '<p>Solo los moderadores pueden revisar evidencias.</p>'
        . '<p><a href="/index.php">Volver al catálogo</a></p></body></html>';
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

$pendientes = pendientesDeRevision($db, (int) $cuenta['participante_id']);

cabecera('Moderación', 'moderacion');
?>
<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1 class="text-4xl font-bold text-emerald-950">Panel de moderación</h1>
        <p class="mt-2 text-stone-600">Sesión de <?= escapar((string) $cuenta['usuario']) ?>. Revisa evidencias y decide si otorgan puntos.</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="/admin_retos.php" class="rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white">Administrar retos</a>
        <a href="/index.php" class="rounded-xl border border-emerald-900 px-5 py-3 font-bold text-emerald-900">Ir al catálogo</a>
    </div>
</div>

<?php if (isset($_SESSION['revision'])): ?>
    <p role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900"><?= escapar((string) $_SESSION['revision']) ?></p>
    <?php unset($_SESSION['revision']); ?>
<?php endif ?>
<?php if ($error !== ''): ?>
    <p role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900"><?= escapar($error) ?></p>
<?php endif ?>

<section class="mt-10" aria-labelledby="pendientes">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="pendientes" class="text-2xl font-bold text-emerald-950">Participaciones pendientes</h2>
        <span class="rounded-xl bg-amber-50 px-4 py-2 text-sm font-bold text-amber-900"><?= count($pendientes) ?> por revisar</span>
    </div>

    <?php if ($pendientes === []): ?>
        <p class="mt-4 rounded-2xl border border-dashed border-stone-300 p-8 text-center">No hay participaciones pendientes que puedas revisar.</p>
    <?php endif ?>

    <div class="mt-4 space-y-5">
        <?php foreach ($pendientes as $participacion): ?>
            <article class="rounded-2xl border border-stone-200 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xl font-bold text-emerald-950"><?= escapar($participacion['titulo']) ?></h3>
                        <p class="mt-1 text-sm text-stone-500">
                            <?= escapar($participacion['nombre_visible']) ?> · Participación #<?= (int) $participacion['id'] ?>
                            · <?= (int) $participacion['puntos'] ?> puntos si se aprueba
                        </p>
                    </div>
                </div>

                <h4 class="mt-5 font-semibold">Evidencia enviada</h4>
                <p class="mt-2 whitespace-pre-wrap break-words text-stone-700"><?= escapar($participacion['evidencia_textual']) ?></p>

                <form method="post" class="mt-5 grid gap-3 border-t border-stone-100 pt-5">
                    <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                    <input type="hidden" name="revisar" value="1">
                    <input type="hidden" name="participacion_id" value="<?= (int) $participacion['id'] ?>">
                    <div>
                        <label class="block font-medium" for="motivo-<?= (int) $participacion['id'] ?>">Motivo de la decisión (opcional)</label>
                        <textarea class="mt-2 w-full rounded-xl border border-stone-300 p-3" id="motivo-<?= (int) $participacion['id'] ?>" name="motivo" maxlength="1000" rows="2"></textarea>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button class="rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white" name="decision" value="aprobada" type="submit">Aprobar y otorgar puntos</button>
                        <button class="rounded-xl border border-red-800 px-5 py-3 font-bold text-red-800" name="decision" value="rechazada" type="submit">Rechazar</button>
                    </div>
                </form>
            </article>
        <?php endforeach ?>
    </div>
</section>

<p class="mt-10 text-sm text-stone-500">
    Regla del proyecto: una participación pendiente o rechazada aporta cero puntos. La aprobación otorga los puntos una sola vez.
</p>
<?php pie(); ?>
