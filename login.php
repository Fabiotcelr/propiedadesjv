<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';

sesionWebIniciar();

$pageTitle = 'Iniciar sesión';
$navActive = 'login';
$pageDescription = 'Inicia sesión en Inmobiliaria JV como usuario o administrador.';

$redirect = urlRedireccionSegura($_GET['next'] ?? $_POST['next'] ?? '');
$sesionExpirada = isset($_GET['expired']);
$error = null;

$usuarioActual = usuarioWebActual();
if ($usuarioActual && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (usuarioWebPuedePanel() && !isset($_GET['next'])) {
        header('Location: admin/dashboard.php');
        exit;
    }
    header('Location: ' . $redirect);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $destino = (string) ($_POST['destino'] ?? 'usuario');
    $redirect = urlRedireccionSegura($_POST['next'] ?? $redirect);

    if ($email === '' || $password === '') {
        $error = 'Completa el email y la contraseña.';
    } else {
        try {
            $user = autenticar_usuario($conn, $email, $password);
            if (!$user) {
                $error = 'Credenciales incorrectas. Verifica tu email y contraseña.';
            } elseif ($destino === 'admin') {
                if (!usuarioPuedeAccederPanel($user)) {
                    $error = 'Tu cuenta no tiene acceso al panel de administración.';
                } else {
                    iniciarSesionPanel($user);
                    header('Location: admin/dashboard.php');
                    exit;
                }
            } else {
                if (usuarioPuedeAccederPanel($user)) {
                    iniciarSesionPanel($user);
                } else {
                    iniciarSesionUsuario($user);
                }
                header('Location: ' . $redirect);
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Error de conexión. Intenta de nuevo en unos minutos.';
        }
    }
}

require __DIR__ . '/includes/header.php';

renderPageHero(
    'Iniciar sesión',
    'Entra como usuario para volver al sitio, o como administrador para gestionar el panel.',
    'Acceso',
    [
        ['label' => 'Inicio', 'href' => 'index.php'],
        ['label' => 'Iniciar sesión'],
    ]
);
?>

<section class="section">
    <div class="container login-page">
        <div class="form-card login-card-public">
            <?php if ($sesionExpirada): ?>
                <div class="alert alert--error" role="status">
                    Tu sesión expiró por inactividad. Vuelve a iniciar sesión.
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert--error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" novalidate>
                <input type="hidden" name="next" value="<?= e($redirect) ?>">

                <div class="form-field">
                    <label for="email">Correo electrónico</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="email"
                        value="<?= e($_POST['email'] ?? '') ?>"
                    >
                </div>

                <div class="form-field">
                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <div class="login-actions">
                    <button type="submit" name="destino" value="usuario" class="btn btn--gold">
                        Entrar como usuario
                    </button>
                    <button type="submit" name="destino" value="admin" class="btn btn--navy">
                        Entrar como administrador
                    </button>
                </div>
            </form>

            <p class="login-foot">
                ¿Aún no tienes cuenta? <a href="registro.php">Regístrate</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
