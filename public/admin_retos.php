<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/vista.php';
require_once dirname(__DIR__) . '/src/retos_admin.php';

use function EcoReto\{
    abrirBaseDatos,
    accesoDenegado,
    actualizarReto,
    cabecera,
    cambiarActivoReto,
    crearReto,
    eliminarReto,
    escapar,
    fechaLegible,
    migas,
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
    accesoDenegado('Solo los moderadores pueden administrar los retos.');
}
if (($cuenta['debe_cambiar_clave'] ?? false) === true) {
    header('Location: /login.php?cambiar=1', true, 303);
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
<?php migas([['Moderación', '/moderacion.php'], ['Administración de retos', null]]) ?>
<div class="flex flex-wrap items-start justify-between gap-4">
    <div>
        <h1>Administración de retos</h1>
        <p class="mt-3 max-w-prose text-base leading-relaxed text-suave">Sesión de <?= escapar((string) $cuenta['usuario']) ?>. Crea, edita, desactiva o elimina retos.</p>
    </div>
    <p class="w-fit rounded-full bg-niebla px-3 py-1 text-xs font-bold"><?= count($retos) ?> retos · <?= $activos ?> activos</p>
</div>

<?php if ($mensaje !== ''): ?>
    <p role="status" class="aviso aviso--exito mt-5"><?= escapar($mensaje) ?> <a href="/index.php">Ver el catálogo</a></p>
<?php endif ?>
<?php if ($error !== ''): ?>
    <p role="alert" class="aviso aviso--error mt-5"><?= escapar($error) ?></p>
<?php endif ?>

<section class="mt-5" aria-labelledby="crear-reto">
    <h2 id="crear-reto">Crear reto</h2>
    <form method="post" class="rounded-xl border border-borde bg-white p-4 sm:p-6 max-w-3xl grid gap-4 mt-5">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <input type="hidden" name="accion" value="crear">
        <div class="campo">
            <label for="nuevo-titulo">Título</label>
            <input id="nuevo-titulo" name="titulo" maxlength="120" value="<?= escapar($borrador['titulo']) ?>" required>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="campo">
                <label for="nuevo-categoria">Categoría</label>
                <input id="nuevo-categoria" name="categoria" maxlength="40" value="<?= escapar($borrador['categoria']) ?>" required>
            </div>
            <div class="campo">
                <label for="nuevo-puntos">Puntos</label>
                <input id="nuevo-puntos" name="puntos" type="number" min="1" max="1000" value="<?= escapar($borrador['puntos']) ?>" required>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="campo">
                <label for="nuevo-inicio">Fecha de inicio</label>
                <input id="nuevo-inicio" name="inicio" type="date" value="<?= escapar($borrador['inicio']) ?>" required>
            </div>
            <div class="campo">
                <label for="nuevo-fin">Fecha de cierre</label>
                <input id="nuevo-fin" name="fin" type="date" value="<?= escapar($borrador['fin']) ?>" required>
            </div>
        </div>
        <div class="campo">
            <label for="nuevo-descripcion">Descripción</label>
            <textarea id="nuevo-descripcion" name="descripcion" maxlength="1000" rows="3" required><?= escapar($borrador['descripcion']) ?></textarea>
        </div>
        <div class="campo">
            <label for="nuevo-evidencia">Evidencia esperada</label>
            <textarea id="nuevo-evidencia" name="evidencia" maxlength="1000" rows="2" required><?= escapar($borrador['evidencia']) ?></textarea>
        </div>
        <div>
            <button class="boton boton--principal" type="submit">Crear reto</button>
        </div>
    </form>
</section>

<section class="mt-5" aria-labelledby="lista-retos">
    <h2 id="lista-retos">Retos existentes</h2>

    <?php if ($retos === []): ?>
        <p class="grid justify-items-start gap-3 rounded-xl border border-dashed border-slate-400 p-5 text-suave sm:p-7">Todavía no hay retos. Crea el primero con el formulario anterior.</p>
    <?php endif ?>

    <div class="mt-3 divide-y divide-borde rounded-xl border border-borde bg-white">
        <?php foreach ($retos as $reto): ?>
            <?php $abrir = $retoEditando === $reto['id']; ?>
            <article class="p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="wrap-anywhere"><?= escapar($reto['titulo']) ?></h3>
                        <p class="mt-1 flex flex-wrap gap-2 text-sm text-suave">
                            <span>#<?= $reto['id'] ?></span>
                            <span><?= escapar($reto['categoria']) ?></span>
                            <span><?= $reto['puntos'] ?> pts</span>
                            <span>
                                <time datetime="<?= escapar($reto['inicio']) ?>"><?= fechaLegible($reto['inicio']) ?></time>
                                –
                                <time datetime="<?= escapar($reto['fin']) ?>"><?= fechaLegible($reto['fin']) ?></time>
                            </span>
                        </p>
                    </div>
                    <p class="estado estado--<?= $reto['activo'] === 1 ? 'abierto' : 'cerrado' ?>">
                        <?= $reto['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </p>
                </div>

                <p class="mt-2 text-sm text-suave">
                    <?= $reto['participaciones'] ?> participación(es) ·
                    <?= $reto['pendientes'] ?> pendiente(s) de revisión.
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="<?= $reto['activo'] === 1 ? 'desactivar' : 'activar' ?>">
                        <button class="boton boton--secundario" type="submit">
                            <?= $reto['activo'] === 1 ? 'Desactivar' : 'Reactivar' ?>
                        </button>
                    </form>
                    <form method="post" onsubmit="return confirm('¿Eliminar este reto? Esta acción no se puede deshacer.');">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="eliminar">
                        <button class="boton boton--peligro" type="submit" <?= $reto['participaciones'] > 0 ? 'disabled title="Tiene participaciones; desactívalo para conservar el historial."' : '' ?>>
                            Eliminar
                        </button>
                    </form>
                </div>

                <details class="mt-3 [&_summary]:w-fit [&_summary]:cursor-pointer [&_summary]:font-semibold [&_summary]:text-marca [&_form]:mt-3" <?= $abrir ? 'open' : '' ?>>
                    <summary>Editar reto</summary>
                    <form method="post" class="rounded-xl border border-borde bg-white p-4 sm:p-6 max-w-3xl grid gap-4">
                        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                        <input type="hidden" name="reto_id" value="<?= $reto['id'] ?>">
                        <input type="hidden" name="accion" value="actualizar">
                        <div class="campo">
                            <label for="titulo-<?= $reto['id'] ?>">Título</label>
                            <input id="titulo-<?= $reto['id'] ?>" name="titulo" maxlength="120" value="<?= escapar($reto['titulo']) ?>" required>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="campo">
                                <label for="categoria-<?= $reto['id'] ?>">Categoría</label>
                                <input id="categoria-<?= $reto['id'] ?>" name="categoria" maxlength="40" value="<?= escapar($reto['categoria']) ?>" required>
                            </div>
                            <div class="campo">
                                <label for="puntos-<?= $reto['id'] ?>">Puntos</label>
                                <input id="puntos-<?= $reto['id'] ?>" name="puntos" type="number" min="1" max="1000" value="<?= $reto['puntos'] ?>" required>
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="campo">
                                <label for="inicio-<?= $reto['id'] ?>">Fecha de inicio</label>
                                <input id="inicio-<?= $reto['id'] ?>" name="inicio" type="date" value="<?= escapar($reto['inicio']) ?>" required>
                            </div>
                            <div class="campo">
                                <label for="fin-<?= $reto['id'] ?>">Fecha de cierre</label>
                                <input id="fin-<?= $reto['id'] ?>" name="fin" type="date" value="<?= escapar($reto['fin']) ?>" required>
                            </div>
                        </div>
                        <div class="campo">
                            <label for="descripcion-<?= $reto['id'] ?>">Descripción</label>
                            <textarea id="descripcion-<?= $reto['id'] ?>" name="descripcion" maxlength="1000" rows="3" required><?= escapar($reto['descripcion']) ?></textarea>
                        </div>
                        <div class="campo">
                            <label for="evidencia-<?= $reto['id'] ?>">Evidencia esperada</label>
                            <textarea id="evidencia-<?= $reto['id'] ?>" name="evidencia" maxlength="1000" rows="2" required><?= escapar($reto['evidencia']) ?></textarea>
                        </div>
                        <div>
                            <button class="boton boton--principal" type="submit">Guardar cambios</button>
                        </div>
                    </form>
                </details>
            </article>
        <?php endforeach ?>
    </div>
</section>
<?php pie(); ?>
