<?php

session_start();

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/admin-functions.php';

/** Inactividad máxima antes de cerrar sesión (segundos). */
const ADMIN_SESSION_TIMEOUT = 1200; // 20 minutos

function adminIniciarSesion(int $userId, string $nombre, string $rol = 'admin'): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = $userId;
    $_SESSION['admin_nombre'] = $nombre;
    $_SESSION['admin_rol'] = $rol === 'admin' ? 'admin' : 'agente';
    $_SESSION['admin_last_activity'] = time();
    $_SESSION['usuario'] = $userId;
    $_SESSION['usuario_nombre'] = $nombre;
    $_SESSION['usuario_rol'] = $rol === 'admin' ? 'admin' : 'agente';
    $_SESSION['usuario_panel'] = 1;
}

function adminRolActual(): string
{
    return ($_SESSION['admin_rol'] ?? 'admin') === 'admin' ? 'admin' : 'agente';
}

function adminEsAdmin(): bool
{
    return adminRolActual() === 'admin';
}

function adminEsAgente(): bool
{
    return adminRolActual() === 'agente';
}

function adminEtiquetaRol(?string $rol = null): string
{
    return ($rol ?? adminRolActual()) === 'admin' ? 'Administrador' : 'Agente';
}

/** Solo rol admin — configuración, usuarios, banners, etc. */
function adminRequireAdmin(): void
{
    adminRequireAuth();
    if (!adminEsAdmin()) {
        header('Location: dashboard.php?sin_permiso=1');
        exit;
    }
}

function adminSincronizarUsuarioSesion(mysqli $conn): ?array
{
    if (!isset($_SESSION['admin'])) {
        return null;
    }
    $usuario = adminObtenerUsuario($conn, (int) $_SESSION['admin']);
    if (!$usuario) {
        return null;
    }
    $_SESSION['admin_nombre'] = $usuario['nombre'];
    $_SESSION['admin_rol'] = ($usuario['rol'] ?? 'admin') === 'admin' ? 'admin' : 'agente';

    return $usuario;
}

function adminCerrarSesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function adminRequireAuth(): void
{
    if (!isset($_SESSION['admin'])) {
        header('Location: login.php');
        exit;
    }

    $ultima = (int) ($_SESSION['admin_last_activity'] ?? 0);
    if ($ultima === 0) {
        $_SESSION['admin_last_activity'] = time();
        return;
    }
    if ((time() - $ultima) > ADMIN_SESSION_TIMEOUT) {
        adminCerrarSesion();
        header('Location: ../index.php?login=1&expired=1');
        exit;
    }

    $_SESSION['admin_last_activity'] = time();
}

function adminCsrfToken(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['admin_csrf'];
}

function adminVerifyCsrf(): bool
{
    $token = $_POST['csrf'] ?? '';
    return $token !== '' && hash_equals(adminCsrfToken(), $token);
}
