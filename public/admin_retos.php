<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/retos_admin.php';

use function EcoReto\{
    abrirBaseDatos,
    actualizarReto,
    cabecera,
    cambiarActivoReto,
    crearReto,
    eliminarReto,
    escapar,
    iniciarSesion,
    listarRetosAdmin,
    pie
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
        . '<p>Solo los moderadores pueden administrar los retos.</p>'
        . '<p><a href="/index.php">Volver al catálogo</a></p></body></html>';
    exit;
}

function redirigirAdmin(string $destino): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

$db = abrirBaseDatos();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$retoEditando = null;

$zona = new DateTimeZone('America/Mexico_City');
$hoy = new DateTimeImmutable('now', $zona);
$borrador = [
    'titulo' => '',
    'categoria' => '',
    'puntos' => '25',
    'inicio' => $hoy->format('Y-m-d'),
    'fin' => $hoy->modify('+7 days')->format('Y-m-d'),
    'descripcion' => '',
    'evidencia' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        $error = 'Recarga la página y vuelve a intentarlo.';
    } else {
        $accion = is_string($_POST['accion'] ?? null) ? $_POST['accion'] : '';
        $id = filter_input(INPUT_POST, 'reto_id', FILTER_VALIDATE_INT);

        try {
            if ($accion === 'crear') {
                $borrador = [
                    'titulo' => is_string($_POST['titulo'] ?? null) ? $_POST['titulo'] : '',
                    'categoria' => is_string($_POST['categoria'] ?? null) ? $_POST['categoria'] : '',
                    'puntos' => is_string($_POST['puntos'] ?? null) ? $_POST['puntos'] : '',
                    'inicio' => is_string($_POST['inicio'] ?? null) ? $_POST['inicio'] : '',
                    'fin' => is_string($_POST['fin'] ?? null) ? $_POST['fin'] : '',
                    'descripcion' => is_string($_POST['descripcion'] ?? null) ? $_POST['descripcion'] : '',
                    'evidencia' => is_string($_POST['evidencia'] ?? null) ? $_POST['evidencia'] : '',
                ];
                crearReto($db, $borrador);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                redirigirAdmin('/admin_retos.php?ok=creado');
            }

            if (!is_int($id) || $id < 1) {
                throw new InvalidArgumentException('El identificador del reto no es válido.');
            }

            if ($accion === 'actualizar') {
                actualizarReto($db, $id, [
                    'titulo' => $_POST['titulo'] ?? '',
                    'categoria' => $_POST['categoria'] ?? '',
                    'puntos' => $_POST['puntos'] ?? '',
                    'inicio' => $_POST['inicio'] ?? '',
                    'fin' => $_POST['fin'] ?? '',
                    'descripcion' => $_POST['descripcion'] ?? '',
                    'evidencia' => $_POST['evidencia'] ?? '',
                ]);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                redirigirAdmin('/admin_retos.php?ok=editado');
            }

            if ($accion === 'activar' || $accion === 'desactivar') {
                cambiarActivoReto($db, $id, $accion === 'activar');
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                redirigirAdmin('/admin_retos.php?ok=' . $accion);
            }

            if ($accion === 'eliminar') {
                eliminarReto($db, $id);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                redirigirAdmin('/admin_retos.php?ok=eliminado');
            }

            throw new InvalidArgumentException('Acción desconocida.');
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            $error = $e->getMessage();
            if ($accion === 'actualizar' && is_int($id)) {
                $retoEditando = $id;
            }
        } catch (DomainException $e) {
            http_response_code(409);
            $error = $e->getMessage();
        } catch (Throwable $e) {
            http_response_code(500);
            $error = 'No se pudo completar la operación. Revisa la base de datos e inténtalo de nuevo.';
        }
    }
}

$mensajes = [
    'creado' => 'Reto creado y publicado en el catálogo.',
    'editado' => 'Reto actualizado correctamente.',
    'activar' => 'Reto reactivado y visible en el catálogo.',
    'desactivar' => 'Reto desactivado. Su historial de participaciones se conserva.',
    'eliminado' => 'Reto eliminado definitivamente.',
];
$mensaje = is_string($_GET['ok'] ?? null) ? ($mensajes[$_GET['ok']] ?? '') : '';

$retos = listarRetosAdmin($db);
$activos = count(array_filter($retos, static fn(array $reto): bool => $reto['activo'] === 1));

cabecera('Administración de retos', 'moderacion');
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="/moderacion.php" class="text-emerald-800 underline">← Panel de moderación</a>
        <h1 class="mt-3 text-4xl font-bold text-emerald-950">Administración de retos</h1>
        <p class="mt-2 text-stone-600">Sesión de <?= escapar((string) $cuenta['usuario']) ?>. Crea, edita, desactiva o elimina retos.</p>
    </div>
    <p class="rounded-xl bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-900"><?= count($retos) ?> retos · <?= $activos ?> activos</p>
</div>

<?php if ($mensaje !== ''): ?>
    <p role="status" class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900"><?= escapar($mensaje) ?></p>
<?php endif ?>
<?php if ($error !== ''): ?>
    <p role="alert" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900"><?= escapar($error) ?></p>
<?php endif ?>

<section class="mt-10" aria-labelledby="crear-reto">
    <h2 id="crear-reto" class="text-2xl font-bold text-emerald-950">Crear reto</h2>
    <form method="post" class="mt-4 grid gap-5 rounded-2xl border border-stone-200 bg-white p-6">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <input type="hidden" name="accion" value="crear">
        <div>
            <label class="block font-medium" for="nuevo-titulo">Título</label>
            <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-titulo" name="titulo" maxlength="120" value="<?= escapar($borrador['titulo']) ?>" required>
        </div>
        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block font-medium" for="nuevo-categoria">Categoría</label>
                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-categoria" name="categoria" maxlength="40" value="<?= escapar($borrador['categoria']) ?>" required>
            </div>
            <div>
                <label class="block font-medium" for="nuevo-puntos">Puntos</label>
                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-puntos" name="puntos" type="number" min="1" max="1000" value="<?= escapar($borrador['puntos']) ?>" required>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label class="block font-medium" for="nuevo-inicio">Fecha de inicio</label>
                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-inicio" name="inicio" type="date" value="<?= escapar($borrador['inicio']) ?>" required>
            </div>
            <div>
                <label class="block font-medium" for="nuevo-fin">Fecha de cierre</label>
                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-fin" name="fin" type="date" value="<?= escapar($borrador['fin']) ?>" required>
            </div>
        </div>
        <div>
            <label class="block font-medium" for="nuevo-descripcion">Descripción</label>
            <textarea class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-descripcion" name="descripcion" maxlength="1000" rows="3" required><?= escapar($borrador['descripcion']) ?></textarea>
        </div>
        <div>
            <label class="block font-medium" for="nuevo-evidencia">Evidencia esperada</label>
            <textarea class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="nuevo-evidencia" name="evidencia" maxlength="1000" rows="2" required><?= escapar($borrador['evidencia']) ?></textarea>
        </div>
        <button class="justify-self-start rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white" type="submit">Crear reto</button>
    </form>
</section>

<section class="mt-10" aria-labelledby="lista-retos">
    <h2 id="lista-retos" class="text-2xl font-bold text-emerald-950">Retos existentes</h2>

    <?php if ($retos === []): ?>
        <p class="mt-4 rounded-2xl border border-dashed border-stone-300 p-8 text-center">Todavía no hay retos. Crea el primero con el formulario anterior.</p>
    <?php endif ?>

    <div class="mt-4 space-y-5">
        <?php foreach ($retos as $reto): ?>
            <?php $abrir = $retoEditando === $reto['id']; ?>
            <article class="rounded-2xl border border-stone-200 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-xl font-bold text-emerald-950"><?= escapar($reto['titulo']) ?></h3>
                        <p class="mt-1 text-sm text-stone-500">#<?= $reto['id'] ?> · <?= escapar($reto['categoria']) ?> · <?= $reto['puntos'] ?> pts · <?= escapar($reto['inicio']) ?> → <?= escapar($reto['fin']) ?></p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-sm font-bold <?= $reto['activo'] === 1 ? 'bg-emerald-100 text-emerald-900' : 'bg-stone-200 text-stone-700' ?>">
                        <?= $reto['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                </div>

                <p class="mt-3 text-sm text-stone-600">
                    <?= $reto['participaciones'] ?> participación(es) ·
                    <?= $reto['pendientes'] ?> pendiente(s) de revisión.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="<?= $reto['activo'] === 1 ? 'desactivar' : 'activar' ?>">
                        <button class="rounded-xl border border-emerald-900 px-4 py-2 font-bold text-emerald-900" type="submit">
                            <?= $reto['activo'] === 1 ? 'Desactivar' : 'Reactivar' ?>
                        </button>
                    </form>
                    <form method="post" onsubmit="return confirm('¿Eliminar este reto? Esta acción no se puede deshacer.');">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="eliminar">
                        <button class="rounded-xl border border-red-800 px-4 py-2 font-bold text-red-800 disabled:opacity-50" type="submit" <?= $reto['participaciones'] > 0 ? 'disabled title="Tiene participaciones; desactívalo para conservar el historial."' : '' ?>>
                            Eliminar
                        </button>
                    </form>
                </div>

                <details class="mt-4 border-t border-stone-100 pt-4" <?= $abrir ? 'open' : '' ?>>
                    <summary class="cursor-pointer font-bold text-emerald-800">Editar reto</summary>
                    <form method="post" class="mt-4 grid gap-4">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="actualizar">
                        <div>
                            <label class="block font-medium" for="titulo-<?= $reto['id'] ?>">Título</label>
                            <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="titulo-<?= $reto['id'] ?>" name="titulo" maxlength="120" value="<?= escapar($reto['titulo']) ?>" required>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-medium" for="categoria-<?= $reto['id'] ?>">Categoría</label>
                                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="categoria-<?= $reto['id'] ?>" name="categoria" maxlength="40" value="<?= escapar($reto['categoria']) ?>" required>
                            </div>
                            <div>
                                <label class="block font-medium" for="puntos-<?= $reto['id'] ?>">Puntos</label>
                                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="puntos-<?= $reto['id'] ?>" name="puntos" type="number" min="1" max="1000" value="<?= $reto['puntos'] ?>" required>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-medium" for="inicio-<?= $reto['id'] ?>">Fecha de inicio</label>
                                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="inicio-<?= $reto['id'] ?>" name="inicio" type="date" value="<?= escapar($reto['inicio']) ?>" required>
                            </div>
                            <div>
                                <label class="block font-medium" for="fin-<?= $reto['id'] ?>">Fecha de cierre</label>
                                <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="fin-<?= $reto['id'] ?>" name="fin" type="date" value="<?= escapar($reto['fin']) ?>" required>
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium" for="descripcion-<?= $reto['id'] ?>">Descripción</label>
                            <textarea class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="descripcion-<?= $reto['id'] ?>" name="descripcion" maxlength="1000" rows="3" required><?= escapar($reto['descripcion']) ?></textarea>
                        </div>
                        <div>
                            <label class="block font-medium" for="evidencia-<?= $reto['id'] ?>">Evidencia esperada</label>
                            <textarea class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="evidencia-<?= $reto['id'] ?>" name="evidencia" maxlength="1000" rows="2" required><?= escapar($reto['evidencia']) ?></textarea>
                        </div>
                        <button class="justify-self-start rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white" type="submit">Guardar cambios</button>
                    </form>
                </details>
            </article>
        <?php endforeach ?>
    </div>
</section>
<?php pie(); ?>
