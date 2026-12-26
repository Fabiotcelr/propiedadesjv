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
$pageDescription = 'Crea tu cuenta de usuario en Propiedades JV.';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = telefonoCompletoDesdePost();
    $password = (string) ($_POST['password'] ?? '');
    $confirmar = (string) ($_POST['password_confirmar'] ?? '');

    if (!telefonoPostEsValido()) {
        $error = 'Indica tu teléfono y el código de área.';
    } elseif (!politicaAceptada()) {
        $error = 'Debes autorizar el tratamiento de tus datos para continuar.';
    } elseif ($password !== $confirmar) {
        $error = 'La contraseña y la confirmación no coinciden.';
    } elseif (!antispamFormularioValido() || antispamEsSpam($nombre)) {
        $error = 'No pudimos validar el formulario. Inténtalo de nuevo.';
    } elseif (seguridadLimiteSuperado($conn, 'registro|' . seguridadIp(), REGISTRO_MAX_IP, REGISTRO_VENTANA)) {
        $error = 'Demasiados registros desde tu conexión. Intenta más tarde.';
    } else {
        seguridadRegistrarIntento($conn, 'registro|' . seguridadIp());
        $result = registrarUsuarioPublico($conn, $nombre, $email, $password, $telefono);
        if ($result['ok']) {
            registrarAceptacionPolitica($conn, 'usuarios', (int) $result['id']);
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
                <?php renderAntispam(); ?>
                <div class="form-field">
                    <label for="nombre">Nombre o nombre y apellido *</label>
                    <input type="text" id="nombre" name="nombre" required autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>">
                </div>
                <div class="form-field">
                    <label for="email">Correo electrónico *</label>
                    <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <?php renderCampoTelefono('telefono', 'Teléfono *'); ?>
                <?php
                renderCampoPassword('password', 'password', 'Contraseña *', [
                    'autocomplete' => 'new-password',
                    'minlength' => PASSWORD_MIN,
                    'hint' => 'Mínimo 10 caracteres, con letras y números. Usa el ojo para verla.',
                ]);
                renderCampoPassword('password_confirmar', 'password_confirmar', 'Confirmar contraseña *', [
                    'autocomplete' => 'new-password',
                    'minlength' => PASSWORD_MIN,
                ]);
                ?>
                <?php renderAceptaPolitica('registro-politica'); ?>
                <button type="submit" class="btn btn--gold" style="width:100%">Registrarme</button>
            </form>
            <p class="login-foot">
                ¿Ya tienes cuenta? <a href="index.php?login=1" data-open-login>Ingresar</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
