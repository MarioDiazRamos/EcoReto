<?php
declare(strict_types=1);
// Funciones para mostrar las páginas
require_once dirname(__DIR__) . '/src/vista.php';

// Conexión con la base de datos SQLite
require_once dirname(__DIR__) . '/src/base_datos.php';

// Funciones de registro y consulta de participaciones
require_once dirname(__DIR__) . '/src/participaciones.php';


use function EcoReto\{
    retos,
    encontrar,
    escapar,
    cabecera,
    pie,
    errorPagina,
    abrirBaseDatos,
    iniciarSesion,
    registrarParticipacion
};

iniciarSesion();

// Crear token CSRF si no existe.
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

// Recuperar el usuario de la sesión.
$cuenta = $_SESSION['cuenta'] ?? null;

$autenticado = is_array($cuenta)
    && isset($cuenta['participante_id'])
    && is_int($cuenta['participante_id'])
    && $cuenta['participante_id'] > 0;

$error = '';
$evidencia = '';
$retoElegido = '';
$guardada = null;

// Seleccionar el reto desde el catálogo.
if (isset($_GET['id'])) {
    try {
        $seleccion = encontrar($_GET);
    } catch (InvalidArgumentException $e) {
        errorPagina(400, $e->getMessage());
    }

    if ($seleccion === null) {
        errorPagina(404, 'El reto seleccionado no existe.');
    }

    $retoElegido = (string) $seleccion['id'];
}

// Procesar el envío del formulario.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    // Solo los usuarios autenticados pueden registrar.
    if (!$autenticado) {
        header('Location: /login.php', true, 303);
        exit;
    }

    $token = $_POST['csrf'] ?? null;
    $valorReto = $_POST['reto_id'] ?? null;
    $valorEvidencia = $_POST['evidencia'] ?? null;

    // Validar token de seguridad.
    if (!is_string($token)
        || !hash_equals($_SESSION['csrf'], $token)) {

        http_response_code(403);
        $error = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';

    } elseif (
        !is_string($valorReto)
        || preg_match('/^[1-9][0-9]{0,8}$/D', $valorReto) !== 1
        || !is_string($valorEvidencia)
    ) {

        http_response_code(422);
        $error = 'Selecciona un reto y escribe una evidencia válida.';

    } else {

        $retoElegido = $valorReto;
        $evidencia = $valorEvidencia;

        try {
            // Registrar en SQLite mediante la función
            // que desarrollamos en el Commit 2.
            $id = registrarParticipacion(
                abrirBaseDatos(),
                (int) $valorReto,
                $cuenta['participante_id'],
                $valorEvidencia
            );

            // Guardar confirmación para la siguiente página.
            $_SESSION['participacion_guardada'] = $id;

            // Renovar token CSRF.
            $_SESSION['csrf'] = bin2hex(random_bytes(32));

            // Evitar repetir el POST al actualizar.
            header('Location: /participar.php', true, 303);
            exit;

        } catch (InvalidArgumentException | DomainException $e) {
            http_response_code(422);
            $error = $e->getMessage();
        }
    }

} elseif (isset($_SESSION['participacion_guardada'])) {

    // Recuperar el mensaje de éxito una sola vez.
    $guardada = (int) $_SESSION['participacion_guardada'];
    unset($_SESSION['participacion_guardada']);
}

cabecera('Registrar participación', 'participar');
?>

<div class="mx-auto max-w-2xl">

    <p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">
        Tu experiencia cuenta
    </p>

    <h1>
        Comparte una acción
    </h1>

    <p class="mt-3 max-w-prose text-base leading-relaxed text-suave">
        Registra tu evidencia. Quedará pendiente de revisión
        y no otorgará puntos hasta que un moderador la apruebe.
    </p>

    <?php if ($guardada !== null): ?>
        <div role="status"
             class="aviso aviso--exito mt-5">
            <p>
                <span class="font-bold">
                    Participación #<?= $guardada ?> guardada correctamente.
                </span>
                Estado: pendiente. Puntos otorgados: 0.
            </p>
            <p class="mt-5">
                <a class="boton boton--texto" href="/pendiente.php?id=<?= $guardada ?>">Ver esta participación</a>
            </p>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p role="alert"
           class="aviso aviso--error mt-5">
            <?= escapar($error) ?>
        </p>
    <?php endif; ?>

    <?php if (!$autenticado): ?>
        <div class="aviso aviso--atencion mt-5">
            <span class="font-bold">
                Para registrar una participación debes
                <a href="/login.php">iniciar sesión</a>.
            </span>
            El formulario se habilita al volver con tu cuenta.
        </div>
    <?php endif; ?>

    <form method="post"
          action="/participar.php"
          class="rounded-xl border border-borde bg-white p-4 sm:p-6 grid gap-4 mt-5">

        <input type="hidden"
               name="csrf"
               value="<?= escapar($_SESSION['csrf']) ?>">

        <div class="campo">
            <label for="reto">
                Reto
            </label>

            <select id="reto"
                    name="reto_id"
                    required>

                <option value="">Selecciona un reto</option>

                <?php foreach (retos() as $reto): ?>
                    <option
                        value="<?= $reto['id'] ?>"
                        <?= $retoElegido === (string) $reto['id'] ? 'selected' : '' ?>>
                        <?= escapar($reto['titulo']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="campo">
            <label for="evidencia">
                Descripción o evidencia textual
            </label>

            <textarea id="evidencia"
                      name="evidencia"
                      rows="5"
                      required
                      minlength="10"
                      maxlength="1000"
                      placeholder="Describe la acción que realizaste…"
                      aria-describedby="ayuda"><?= escapar($evidencia) ?></textarea>

            <p id="ayuda" class="text-sm text-suave">
                De 10 a 1000 caracteres. El servidor revisará
                los datos antes de guardarlos.
            </p>
        </div>

        <button type="submit"
                class="boton boton--principal"
                <?= $autenticado ? '' : 'disabled' ?>>
            Registrar participación
        </button>


    </form>

    <?php if ($autenticado): ?>

        <p class="mt-5">
            <a href="/pendiente.php" class="boton boton--texto">
                Ver mis participaciones
            </a>
        </p>

    <?php endif; ?>

</div>

<?php pie(); ?>
