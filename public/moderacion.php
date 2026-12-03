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
if (($cuenta['debe_cambiar_clave'] ?? true) !== false) {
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
<div class="encabezado-panel">
    <div>
        <h1>Panel de moderación</h1>
        <p class="entradilla">Sesión de <?= escapar((string) $cuenta['usuario']) ?>. Revisa evidencias y decide si otorgan puntos.</p>
    </div>
    <div class="encabezado-panel__acciones">
        <a href="/admin_retos.php" class="boton boton--principal">Administrar retos</a>
        <a href="/index.php" class="boton boton--secundario">Ir al catálogo</a>
    </div>
</div>

<?php if (isset($_SESSION['revision'])): ?>
    <p role="status" class="aviso aviso--exito separado"><?= escapar((string) $_SESSION['revision']) ?></p>
    <?php unset($_SESSION['revision']); ?>
<?php endif ?>
<?php if ($error !== ''): ?>
    <p role="alert" class="aviso aviso--error separado"><?= escapar($error) ?></p>
<?php endif ?>

<section class="separado" aria-labelledby="pendientes">
    <div class="resumen-resultados">
        <h2 id="pendientes">Participaciones pendientes</h2>
        <p class="contador contador--atencion"><?= $filtroReto > 0 ? count($pendientes) . ' de ' . count($pendientesTodos) : count($pendientes) ?> por revisar</p>
    </div>

    <div class="revision__barra">
        <?php if (count($retosPendientes) > 1 || $filtroReto > 0): ?>
        <div class="filtros-activos">
            <span class="filtros-activos__titulo">Filtrar por reto</span>
            <a class="chip" href="<?= escapar($enlaceRevision(['reto' => null])) ?>"<?= $filtroReto === 0 ? ' aria-current="true"' : '' ?>>Todos (<?= count($pendientesTodos) ?>)</a>
            <?php foreach ($retosPendientes as $idReto => $datos): ?>
            <a class="chip" href="<?= escapar($enlaceRevision(['reto' => $idReto])) ?>"<?= $filtroReto === $idReto ? ' aria-current="true"' : '' ?>><?= escapar($datos['titulo']) ?> (<?= $datos['total'] ?>)</a>
            <?php endforeach ?>
        </div>
        <?php endif ?>
        <a class="revision__orden" href="<?= escapar($enlaceRevision(['orden' => $ordenRevision === 'recientes' ? null : 'recientes'])) ?>">
            <?= $ordenRevision === 'recientes' ? 'Ver las más antiguas primero' : 'Ver las más recientes primero' ?>
        </a>
    </div>

    <?php if ($pendientes === []): ?>
        <p class="vacio"><?= $filtroReto > 0 ? 'No hay participaciones pendientes de este reto.' : 'No hay participaciones pendientes que puedas revisar.' ?></p>
    <?php endif ?>

    <div class="revision">
        <?php foreach ($pendientes as $participacion): ?>
            <article class="revision__entrada">
                <div class="revision__cabecera">
                    <div>
                        <h3 class="revision__titulo"><?= escapar($participacion['titulo']) ?></h3>
                        <p class="revision__datos">
                            <span><?= escapar($participacion['nombre_visible']) ?></span>
                            <span>Participación #<?= (int) $participacion['id'] ?></span>
                            <span><?= (int) $participacion['puntos'] ?> puntos si se aprueba</span>
                        </p>
                    </div>
                </div>

                <div class="evidencia">
                    <span class="registro__etiqueta">Evidencia enviada</span>
                    <p class="evidencia__texto"><?= escapar($participacion['evidencia_textual']) ?></p>
                </div>

                <form method="post" class="decision">
                    <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                    <input type="hidden" name="revisar" value="1">
                    <input type="hidden" name="participacion_id" value="<?= (int) $participacion['id'] ?>">
                    <p class="decision__titulo">Decisión</p>
                    <div class="campo">
                        <label for="motivo-<?= (int) $participacion['id'] ?>">Motivo de la decisión (opcional)</label>
                        <textarea id="motivo-<?= (int) $participacion['id'] ?>" name="motivo" maxlength="1000" rows="2"></textarea>
                        <p class="campo__ayuda">Si lo escribes, la persona lo verá junto a su evidencia.</p>
                    </div>
                    <div class="acciones decision__acciones">
                        <button class="boton boton--principal boton--bloque" name="decision" value="aprobada" type="submit">Aprobar y otorgar puntos</button>
                    </div>
                    <div class="decision__separador">
                        <button class="boton boton--peligro boton--bloque" name="decision" value="rechazada" type="submit">Rechazar</button>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<p class="nota separado">
    Regla del proyecto: una participación pendiente o rechazada aporta cero puntos. La aprobación otorga los puntos una sola vez.
</p>
<?php pie(); ?>
