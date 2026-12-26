<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/web-session.php';

sesionWebIniciar();

$redirect = urlRedireccionSegura($_GET['next'] ?? $_POST['next'] ?? '');

$usuarioActual = usuarioWebActual();
if ($usuarioActual && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (usuarioWebPuedePanel()) {
        header('Location: admin/dashboard.php');
        exit;
    }
    header('Location: cuenta.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $qs = ['login' => '1'];
    if (isset($_GET['expired'])) {
        $qs['expired'] = '1';
    }
    if ($redirect !== '' && $redirect !== 'index.php') {
        $qs['next'] = $redirect;
    }
    header('Location: index.php?' . http_build_query($qs));
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$redirect = urlRedireccionSegura($_POST['next'] ?? $redirect);
$error = null;

if ($email === '' || $password === '') {
    $error = 'Completa el correo y la contraseña.';
} else {
    try {
        if (seguridadLoginBloqueado($conn, $email)) {
            $_SESSION['login_error'] = 'Demasiados intentos fallidos. Espera 15 minutos y vuelve a intentar.';
            header('Location: index.php?login=1');
            exit;
        }
        $user = autenticar_usuario($conn, $email, $password);
        if ($user) {
            seguridadLoginCorrecto($conn, $email);
        }
        if (!$user) {
            seguridadLoginFallido($conn, $email);
            $error = 'Credenciales incorrectas. Verifica tu correo y contraseña.';
        } elseif (usuarioPuedeAccederPanel($user)) {
            iniciarSesionPanel($user);
            header('Location: admin/dashboard.php');
            exit;
        } else {
            iniciarSesionUsuario($user);
            header('Location: cuenta.php');
            exit;
        }
    } catch (Throwable $e) {
        $error = 'Error de conexión. Intenta de nuevo en unos minutos.';
    }
}

$_SESSION['login_error'] = $error;
header('Location: index.php?login=1');
exit;
