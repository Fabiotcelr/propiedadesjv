<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';

sesionWebIniciar();
sesionWebVigilar();

$usuario = usuarioWebActual();
if (!$usuario) {
    header('Location: index.php?login=1');
    exit;
}

$pageTitle = 'Mi cuenta';
$navActive = 'cuenta';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Tu cuenta de usuario en Inmobiliaria JV.';

$email = (string) ($usuario['email'] ?? '');
$telefono = (string) ($usuario['telefono'] ?? '');
if ($email === '' || $telefono === '') {
    try {
        asegurarColumnaTelefonoUsuarios($conn);
        $stmt = $conn->prepare('SELECT email, telefono, nombre, rol FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $usuario['id']);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($row) {
            $email = $email !== '' ? $email : (string) ($row['email'] ?? '');
            $telefono = $telefono !== '' ? $telefono : (string) ($row['telefono'] ?? '');
            $usuario['nombre'] = (string) ($row['nombre'] ?? $usuario['nombre']);
            $usuario['rol'] = (string) ($row['rol'] ?? $usuario['rol']);
        }
    } catch (Throwable $e) {
    }
}

$mensaje = null;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = cambiarPasswordUsuario(
        $conn,
        (int) $usuario['id'],
        (string) ($_POST['password_actual'] ?? ''),
        (string) ($_POST['password_nueva'] ?? ''),
        (string) ($_POST['password_confirmar'] ?? '')
    );
    if ($result['ok']) {
        $mensaje = 'Contraseña actualizada.';
    } else {
        $error = $result['error'] ?? 'No se pudo cambiar la contraseña.';
    }
}

$rolLabel = (($usuario['rol'] ?? '') === 'usuario') ? 'Usuario' : etiquetaRolPublico($usuario['rol'] ?? 'usuario');

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container account-page">
        <div class="form-card">
            <h1 class="section-title" style="font-size:1.6rem;margin-bottom:0.35rem">Mi cuenta</h1>
            <p class="account-page__hint">Estos datos son de tu perfil de usuario.</p>

            <dl class="account-dl">
                <div>
                    <dt>Nombre</dt>
                    <dd><?= e($usuario['nombre']) ?></dd>
                </div>
                <div>
                    <dt>Correo electrónico</dt>
                    <dd><?= e($email !== '' ? $email : '—') ?></dd>
                </div>
                <div>
                    <dt>Teléfono</dt>
                    <dd><?= e($telefono !== '' ? $telefono : '—') ?></dd>
                </div>
                <div>
                    <dt>Rol</dt>
                    <dd><?= e($rolLabel) ?></dd>
                </div>
            </dl>

            <?php if ($mensaje): ?><div class="alert alert--success"><?= e($mensaje) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert--error"><?= e($error) ?></div><?php endif; ?>

            <h2 style="font-size:1.05rem;margin:1.5rem 0 0.75rem">Cambiar contraseña</h2>
            <form method="post" novalidate>
                <div class="form-field">
                    <label for="password_actual">Contraseña actual</label>
                    <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password">
                </div>
                <div class="form-field">
                    <label for="password_nueva">Nueva contraseña</label>
                    <input type="password" id="password_nueva" name="password_nueva" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-field">
                    <label for="password_confirmar">Confirmar nueva contraseña</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn--navy" style="width:100%">Guardar contraseña</button>
            </form>

            <p class="login-foot">
                <a href="logout.php?next=index.php">Cerrar sesión</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
