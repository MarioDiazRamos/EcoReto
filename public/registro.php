<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';
require_once dirname(__DIR__) . '/src/vista.php';

use function EcoReto\{
    abrirBaseDatos,
    cabecera,
    crearCuentaParticipante,
    escapar,
    iniciarSesion,
    pie
};

iniciarSesion();
if (isset($_SESSION['cuenta'])) {
    header('Location: /login.php', true, 303);
    exit;
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$nombreVisible = '';
$usuario = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    $nombre = $_POST['nombre_visible'] ?? null;
    $nombreUsuario = $_POST['usuario'] ?? null;
    $clave = $_POST['clave'] ?? null;
    $confirmacion = $_POST['confirmacion'] ?? null;

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        $error = 'Recarga la página y vuelve a intentarlo.';
    } elseif (!is_string($nombre)
        || !is_string($nombreUsuario)
        || !is_string($clave)
        || !is_string($confirmacion)) {
        http_response_code(422);
        $error = 'Completa todos los campos del formulario.';
    } else {
        $nombreVisible = $nombre;
        $usuario = $nombreUsuario;
        try {
            crearCuentaParticipante(
                abrirBaseDatos(),
                $nombre,
                $nombreUsuario,
                $clave,
                $confirmacion
            );
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: /login.php?registro=1', true, 303);
            exit;
        } catch (InvalidArgumentException | DomainException $e) {
            http_response_code(422);
            $error = $e->getMessage();
        }
    }
}

cabecera('Crear cuenta', 'cuenta');
?>
<section class="columna-formulario">
    <p class="antetitulo">Únete a la comunidad</p>
    <h1>Crear cuenta de participante</h1>
    <p class="entradilla">Usa tus datos para registrar acciones y consultar el avance de tus retos.</p>

    <?php if ($error !== ''): ?>
        <p role="alert" class="aviso aviso--error separado"><?= escapar($error) ?></p>
    <?php endif ?>

    <form method="post" class="panel formulario separado">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <div class="campo">
            <label for="nombre_visible">Nombre visible</label>
            <input id="nombre_visible" name="nombre_visible" value="<?= escapar($nombreVisible) ?>" maxlength="80" autocomplete="name" required>
            <p class="campo__ayuda">Así aparecerás en el ranking.</p>
        </div>
        <div class="campo">
            <label for="usuario">Nombre de usuario</label>
            <input id="usuario" name="usuario" value="<?= escapar($usuario) ?>" minlength="3" maxlength="30" autocomplete="username" required>
            <p class="campo__ayuda">De 3 a 30 letras, números, punto, guion o guion bajo.</p>
        </div>
        <div class="campo">
            <label for="clave">Contraseña</label>
            <input id="clave" name="clave" type="password" minlength="12" autocomplete="new-password" required>
            <p class="campo__ayuda">Usa al menos 12 caracteres.</p>
        </div>
        <div class="campo">
            <label for="confirmacion">Confirma la contraseña</label>
            <input id="confirmacion" name="confirmacion" type="password" minlength="12" autocomplete="new-password" required>
        </div>
        <button class="boton boton--principal boton--bloque" type="submit">Crear cuenta</button>
    </form>

    <p class="meta">¿Ya tienes una cuenta? <a href="/login.php">Inicia sesión</a>.</p>
</section>
<?php pie(); ?>
