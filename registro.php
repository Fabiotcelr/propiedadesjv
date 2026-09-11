<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';

sesionWebIniciar();
sesionWebVigilar();

if (usuarioWebActual()) {
    header('Location: ' . (usuarioWebPuedePanel() ? 'admin/dashboard.php' : 'cuenta.php'));
    exit;
}

$pageTitle = 'Registro';
$navActive = '';
$bodyClass = 'page-inner page-no-hero';
$pageDescription = 'Crea tu cuenta de usuario en Inmobiliaria JV.';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = telefonoCompletoDesdePost();
    $password = (string) ($_POST['password'] ?? '');
    $confirmar = (string) ($_POST['password_confirmar'] ?? '');

    if (!telefonoPostEsValido()) {
        $error = 'Indica tu teléfono y el código de área.';
    } elseif ($password !== $confirmar) {
        $error = 'La contraseña y la confirmación no coinciden.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        $result = registrarUsuarioPublico($conn, $nombre, $email, $password, $telefono);
        if ($result['ok']) {
            iniciarSesionUsuario([
                'id' => (int) $result['id'],
                'nombre' => $nombre,
                'email' => $email,
                'telefono' => $result['telefono'] ?? $telefono,
                'rol' => 'usuario',
                'acceso_panel' => 0,
            ]);
            header('Location: cuenta.php');
            exit;
        }
        $error = $result['error'] ?? 'No se pudo completar el registro.';
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container" style="max-width:520px">
        <div class="form-card">
            <h1 class="section-title" style="font-size:1.6rem;margin-bottom:0.75rem">Crear cuenta</h1>
            <p style="color:var(--text-muted);margin-bottom:1.25rem">Te registras como usuario para ver tu perfil y contactarnos.</p>

            <?php if ($error): ?>
                <div class="alert alert--error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="registro.php" novalidate>
                <div class="form-field">
                    <label for="nombre">Nombre o nombre y apellido *</label>
                    <input type="text" id="nombre" name="nombre" required autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>">
                </div>
                <div class="form-field">
                    <label for="email">Correo electrónico *</label>
                    <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <?php renderCampoTelefono('telefono', 'Teléfono *'); ?>
                <div class="form-field">
                    <label for="password">Contraseña *</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    <small style="color:var(--text-muted)">Mínimo 8 caracteres.</small>
                </div>
                <div class="form-field">
                    <label for="password_confirmar">Confirmar contraseña *</label>
                    <input type="password" id="password_confirmar" name="password_confirmar" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn--gold" style="width:100%">Registrarme</button>
            </form>
            <p class="login-foot">
                ¿Ya tienes cuenta? <a href="index.php?login=1" data-open-login>Ingresar</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
