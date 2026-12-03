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
<div class="mx-auto max-w-2xl">
<?php if ($autenticado): ?>
    <p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">Tu cuenta</p>
    <h1>Sesión iniciada</h1>

    <div class="rounded-xl border border-borde bg-white p-4 sm:p-6 mt-5">
        <dl class="grid gap-2 [&_div]:flex [&_div]:flex-wrap [&_div]:justify-between [&_div]:gap-2 [&_dt]:text-suave [&_dd]:font-semibold [&_dd]:wrap-anywhere">
            <div><dt>Usuario</dt><dd><?= escapar($cuenta['usuario']) ?></dd></div>
            <div><dt>Rol</dt><dd><?= escapar((string) $cuenta['rol']) ?></dd></div>
        </dl>

        <div class="flex flex-wrap items-center gap-3 mt-5">
            <a href="/pendiente.php" class="boton boton--principal">Mis participaciones</a>
            <a href="/participar.php" class="boton boton--secundario">Registrar participación</a>
            <?php if (($cuenta['rol'] ?? '') === 'moderador'): ?>
                <a href="/moderacion.php" class="boton boton--secundario">Revisar evidencias</a>
                <a href="/admin_retos.php" class="boton boton--secundario">Administrar retos</a>
            <?php endif ?>
        </div>

        <form method="post" action="/logout.php" class="mt-4 border-t border-borde pt-2">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <button type="submit" class="boton boton--texto boton--peligro-texto">Cerrar sesión</button>
        </form>
    </div>
<?php else: ?>
    <p class="mb-2 flex items-center gap-2 text-xs font-bold tracking-[.16em] uppercase before:h-px before:w-6 before:bg-amber-700 before:content-['']">Acceso a tu cuenta</p>
    <h1>Iniciar sesión en EcoReto</h1>
    <p class="mt-3 max-w-prose text-base leading-relaxed text-suave">Necesitas una cuenta para registrar evidencias y consultar tus puntos.</p>

    <div class="grid gap-4 mt-5">
        <?php if ($error !== ''): ?>
            <p role="alert" class="aviso aviso--error"><?= escapar($error) ?></p>
        <?php endif; ?>

        <form method="post" class="rounded-xl border border-borde bg-white p-4 sm:p-6 grid gap-4">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <div class="campo">
                <label for="usuario">Usuario</label>
                <input id="usuario" name="usuario" autocomplete="username" required>
            </div>
            <div class="campo">
                <label for="clave">Clave</label>
                <input id="clave" name="clave" type="password" autocomplete="current-password" required>
            </div>
            <button class="boton boton--principal w-full" type="submit">Entrar</button>
        </form>
    </div>

    <p class="text-sm text-suave mt-5">
        ¿No tienes cuenta de demostración? Ejecuta este comando
        desde la raíz del proyecto:
    </p>

    <p class="text-sm text-suave">
        <code>php scripts/crear_usuarios_demo.php</code>
    </p>
<?php endif; ?>
</div>
<?php pie(); ?>
