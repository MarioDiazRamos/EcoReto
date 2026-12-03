<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/base_datos.php';
require_once dirname(__DIR__) . '/src/autenticacion.php';
require_once dirname(__DIR__) . '/src/vista.php';

use function EcoReto\{abrirBaseDatos, autenticar, cabecera, escapar, iniciarSesion, pie};
use function EcoReto\cambiarClave;

iniciarSesion();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$db = abrirBaseDatos();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        $error = 'Recarga la página y vuelve a intentarlo.';
    } elseif (($_POST['accion'] ?? '') === 'cambiar_clave') {
        $cuentaActual = $_SESSION['cuenta'] ?? null;
        if (!is_array($cuentaActual)
            || ($cuentaActual['rol'] ?? '') !== 'moderador'
            || !is_int($cuentaActual['participante_id'] ?? null)) {
            http_response_code(403);
            $error = 'Inicia sesión como administrador para cambiar la contraseña.';
        } else {
            $actual = $_POST['clave_actual'] ?? null;
            $nueva = $_POST['clave_nueva'] ?? null;
            $confirmacion = $_POST['confirmacion'] ?? null;
            if (!is_string($actual) || !is_string($nueva) || !is_string($confirmacion)) {
                http_response_code(422);
                $error = 'Completa los campos de contraseña.';
            } else {
                try {
                    cambiarClave(
                        $db,
                        $cuentaActual['participante_id'],
                        $actual,
                        $nueva,
                        $confirmacion
                    );
                    $_SESSION['cuenta']['debe_cambiar_clave'] = false;
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['mensaje_cuenta'] = 'Contraseña actualizada correctamente.';
                    header('Location: /login.php', true, 303);
                    exit;
                } catch (InvalidArgumentException | DomainException $e) {
                    http_response_code(422);
                    $error = $e->getMessage();
                }
            }
        }
    } else {
        $usuario = $_POST['usuario'] ?? null;
        $clave = $_POST['clave'] ?? null;
        if (is_string($usuario) && is_string($clave)) {
            $cuenta = autenticar($db, $usuario, $clave);

            if ($cuenta === null) {
                $error = 'Usuario o clave incorrectos.';
            } else {
                session_regenerate_id(true);
                $_SESSION['cuenta'] = $cuenta;
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                $destino = $cuenta['debe_cambiar_clave']
                    ? '/login.php?cambiar=1'
                    : '/login.php';
                header('Location: ' . $destino, true, 303);
                exit;
            }
        } else {
            http_response_code(422);
            $error = 'Usuario o clave inválidos.';
        }
    }
}

$cuenta = $_SESSION['cuenta'] ?? null;
$autenticado = is_array($cuenta)
    && isset($cuenta['usuario'], $cuenta['rol'])
    && is_string($cuenta['usuario']);
$requiereCambioClave = $autenticado
    && ($cuenta['rol'] ?? '') === 'moderador'
    && ($cuenta['debe_cambiar_clave'] ?? true) !== false;
$mensajeCuenta = is_string($_SESSION['mensaje_cuenta'] ?? null)
    ? $_SESSION['mensaje_cuenta']
    : '';
unset($_SESSION['mensaje_cuenta']);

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

        <?php if ($mensajeCuenta !== ''): ?>
            <p role="status" class="aviso aviso--exito"><?= escapar($mensajeCuenta) ?></p>
        <?php endif ?>
        <?php if ($error !== ''): ?>
            <p role="alert" class="aviso aviso--error"><?= escapar($error) ?></p>
        <?php endif ?>

        <?php if ($requiereCambioClave): ?>
            <p role="alert" class="aviso aviso--atencion separado">
                Antes de usar la administración debes reemplazar la contraseña temporal.
            </p>
            <form method="post" class="formulario separado">
                <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                <input type="hidden" name="accion" value="cambiar_clave">
                <div class="campo">
                    <label for="clave_actual">Contraseña actual</label>
                    <input id="clave_actual" name="clave_actual" type="password" autocomplete="current-password" required>
                </div>
                <div class="campo">
                    <label for="clave_nueva">Nueva contraseña</label>
                    <input id="clave_nueva" name="clave_nueva" type="password" autocomplete="new-password" minlength="12" required>
                    <p class="campo__ayuda">Usa al menos 12 caracteres.</p>
                </div>
                <div class="campo">
                    <label for="confirmacion">Confirma la nueva contraseña</label>
                    <input id="confirmacion" name="confirmacion" type="password" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="boton boton--principal boton--bloque" type="submit">Cambiar contraseña y continuar</button>
            </form>
        <?php else: ?>
        <div class="acciones separado">
            <a href="/pendiente.php" class="boton boton--principal">Mis participaciones</a>
            <a href="/participar.php" class="boton boton--secundario">Registrar participación</a>
            <?php if (($cuenta['rol'] ?? '') === 'moderador'): ?>
                <a href="/moderacion.php" class="boton boton--secundario">Revisar evidencias</a>
                <a href="/admin_retos.php" class="boton boton--secundario">Administrar retos</a>
            <?php endif ?>
        </div>
        <?php if (($cuenta['rol'] ?? '') === 'moderador'): ?>
            <details class="separado">
                <summary>Cambiar contraseña</summary>
                <form method="post" class="formulario separado">
                    <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
                    <input type="hidden" name="accion" value="cambiar_clave">
                    <div class="campo">
                        <label for="clave_actual">Contraseña actual</label>
                        <input id="clave_actual" name="clave_actual" type="password" autocomplete="current-password" required>
                    </div>
                    <div class="campo">
                        <label for="clave_nueva">Nueva contraseña</label>
                        <input id="clave_nueva" name="clave_nueva" type="password" autocomplete="new-password" minlength="12" required>
                        <p class="campo__ayuda">Usa al menos 12 caracteres.</p>
                    </div>
                    <div class="campo">
                        <label for="confirmacion">Confirma la nueva contraseña</label>
                        <input id="confirmacion" name="confirmacion" type="password" autocomplete="new-password" minlength="12" required>
                    </div>
                    <button class="boton boton--principal" type="submit">Guardar contraseña</button>
                </form>
            </details>
        <?php endif ?>
        <?php endif ?>

        <form method="post" action="/logout.php" class="cierre-sesion">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <button type="submit" class="boton boton--texto boton--peligro-texto">Cerrar sesión</button>
        </form>
    </div>
<?php else: ?>
    <p class="antetitulo">Acceso a tu cuenta</p>
    <h1>Iniciar sesión en EcoReto</h1>
    <p class="entradilla">Necesitas una cuenta para registrar evidencias y consultar tus puntos.</p>

    <?php if (($_GET['registro'] ?? '') === '1'): ?>
        <p role="status" class="aviso aviso--exito separado">
            Cuenta creada correctamente. Ya puedes iniciar sesión.
        </p>
    <?php endif ?>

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
        ¿Aún no tienes cuenta?
        <a href="/registro.php">Regístrate como participante</a>.
    </p>
<?php endif; ?>
</div>
<?php pie(); ?>
