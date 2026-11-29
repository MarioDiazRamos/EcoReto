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
<div class="max-w-xl mx-auto">
<?php if ($autenticado): ?>
    <p class="font-bold text-emerald-700">Tu cuenta</p>
    <h1 class="mt-3 text-4xl font-bold text-emerald-950">Sesión iniciada</h1>

    <div class="mt-6 rounded-2xl border border-stone-200 bg-white p-6">
        <p class="text-stone-700">Usuario: <strong><?= escapar($cuenta['usuario']) ?></strong></p>
        <p class="mt-2 text-stone-700">Rol: <strong><?= escapar((string) $cuenta['rol']) ?></strong></p>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="/pendiente.php" class="rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white">Mis participaciones</a>
            <a href="/participar.php" class="rounded-xl border border-emerald-900 px-5 py-3 font-bold text-emerald-900">Registrar participación</a>
            <?php if (($cuenta['rol'] ?? '') === 'moderador'): ?>
                <a href="/moderacion.php" class="rounded-xl border border-emerald-900 px-5 py-3 font-bold text-emerald-900">Revisar evidencias</a>
                <a href="/admin_retos.php" class="rounded-xl border border-emerald-900 px-5 py-3 font-bold text-emerald-900">Administrar retos</a>
            <?php endif ?>
        </div>

        <form method="post" action="/logout.php" class="mt-6 border-t border-stone-100 pt-5">
            <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
            <button type="submit" class="font-bold text-red-800 underline">Cerrar sesión</button>
        </form>
    </div>
<?php else: ?>
    <p class="font-bold text-emerald-700">Acceso a tu cuenta</p>
    <h1 class="mt-3 text-4xl font-bold text-emerald-950">Iniciar sesión en EcoReto</h1>
    <p class="mt-4 text-stone-600">Necesitas una cuenta para registrar evidencias y consultar tus puntos.</p>

    <?php if ($error !== ''): ?>
        <p role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900"><?= escapar($error) ?></p>
    <?php endif; ?>

    <form method="post" class="mt-6 grid gap-5 rounded-2xl border border-stone-200 bg-white p-6">
        <input type="hidden" name="csrf" value="<?= escapar($_SESSION['csrf']) ?>">
        <div>
            <label class="block font-medium" for="usuario">Usuario</label>
            <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="usuario" name="usuario" autocomplete="username" required>
        </div>
        <div>
            <label class="block font-medium" for="clave">Clave</label>
            <input class="mt-2 w-full rounded-xl border border-stone-300 px-4 py-3" id="clave" name="clave" type="password" autocomplete="current-password" required>
        </div>
        <button class="rounded-xl bg-emerald-900 px-5 py-3 font-bold text-white" type="submit">Entrar</button>
    </form>

    <p class="mt-5 text-sm text-stone-500">
        ¿No tienes cuenta de demostración? Ejecuta
        <code class="rounded bg-stone-200 px-1">php scripts/crear_usuarios_demo.php</code>
        desde la raíz del proyecto.
    </p>
<?php endif; ?>
</div>
<?php pie(); ?>
