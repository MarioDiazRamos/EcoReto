<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';
require_once dirname(__DIR__) . '/src/vista.php';

use function EcoReto\{abrirBaseDatos, autenticar, cabecera, escapar, iniciarSesion, pie};

iniciarSesion();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $usuario = $_POST['usuario'] ?? '';
    $clave = $_POST['clave'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        $error = 'Recarga la página y vuelve a intentarlo.';
    } elseif (is_string($usuario) && is_string($clave)) {
        $cuenta = autenticar(abrirBaseDatos(), $usuario, $clave);

        if ($cuenta === null) {
            $error = 'Usuario o clave incorrectos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['cuenta'] = $cuenta;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: /login.php', true, 303);
            exit;
        }
    } else {
        $error = 'Usuario o clave inválidos.';
    }
}

$cuenta = $_SESSION['cuenta'] ?? null;
$autenticado = is_array($cuenta)
    && isset($cuenta['usuario'], $cuenta['rol'])
    && is_string($cuenta['usuario']);

cabecera('Iniciar sesión', 'cuenta');
?>
<div class="columna-formulario">
<?php if ($autenticado): ?>
    <p class="antetitulo">Tu cuenta</p>
    <h1>Sesión iniciada</h1>

    <div class="panel separado">
        <dl class="datos-cuenta">
            <div><dt>Usuario</dt><dd><?= escapar($cuenta['usuario']) ?></dd></div>
            <div><dt>Rol</dt><dd><?= escapar((string) $cuenta['rol']) ?></dd></div>
        </dl>

        <div class="acciones separado">
            <a href="/pendiente.php" class="boton boton--principal">Mis participaciones</a>
            <a href="/participar.php" class="boton boton--secundario">Registrar participación</a>
            <?php if (($cuenta['rol'] ?? '') === 'moderador'): ?>
                <a href="/moderacion.php" class="boton boton--secundario">Revisar evidencias</a>
                <a href="/admin_retos.php" class="boton boton--secundario">Administrar retos</a>
            <?php endif ?>
        </div>

        <form method="post" action="/logout.php" class="cierre-sesion">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <button type="submit" class="boton boton--texto boton--peligro-texto">Cerrar sesión</button>
        </form>
    </div>
<?php else: ?>
    <p class="antetitulo">Acceso a tu cuenta</p>
    <h1>Iniciar sesión en EcoReto</h1>
    <p class="entradilla">Necesitas una cuenta para registrar evidencias y consultar tus puntos.</p>

    <div class="apilar separado">
        <?php if ($error !== ''): ?>
            <p role="alert" class="aviso aviso--error"><?= escapar($error) ?></p>
        <?php endif; ?>

        <form method="post" class="panel formulario">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <div class="campo">
                <label for="usuario">Usuario</label>
                <input id="usuario" name="usuario" autocomplete="username" required>
            </div>
            <div class="campo">
                <label for="clave">Clave</label>
                <input id="clave" name="clave" type="password" autocomplete="current-password" required>
            </div>
            <button class="boton boton--principal boton--bloque" type="submit">Entrar</button>
        </form>
    </div>

    <p class="meta separado">
        ¿No tienes cuenta de demostración? Ejecuta este comando
        desde la raíz del proyecto:
    </p>

    <p class="meta">
        <code>php scripts/crear_usuarios_demo.php</code>
    </p>
<?php endif; ?>
</div>
<?php pie(); ?>
