<?php

declare(strict_types=1);

function sesionWebIniciar(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function urlPaginaActual(): string
{
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');

    if (in_array($script, ['login.php', 'registro.php', 'logout.php'], true)) {
        return 'index.php';
    }

    return $qs !== '' ? $script . '?' . $qs : $script;
}

function urlRedireccionSegura(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || str_contains($url, "\n") || str_contains($url, "\r") || str_contains($url, '..')) {
        return 'index.php';
    }
    if (preg_match('#^(https?:)?//#i', $url)) {
        return 'index.php';
    }
    if (str_starts_with($url, '/')) {
        return 'index.php';
    }
    if (!preg_match('#^[a-zA-Z0-9_\-./?&=%]+$#', $url)) {
        return 'index.php';
    }

    $path = strtolower((string) parse_url($url, PHP_URL_PATH));
    if (str_contains($path, 'logout.php')) {
        return 'index.php';
    }

    return $url;
}

function iniciarSesionUsuario(array $user): void
{
    sesionWebIniciar();
    if (!isset($_SESSION['admin'])) {
        session_regenerate_id(true);
    }
    $_SESSION['usuario'] = (int) $user['id'];
    $_SESSION['usuario_nombre'] = (string) $user['nombre'];
    $_SESSION['usuario_rol'] = (string) ($user['rol'] ?? 'agente');
    $_SESSION['usuario_panel'] = !empty($user['acceso_panel']) || (($user['rol'] ?? '') === 'admin') ? 1 : 0;
}

function iniciarSesionPanel(array $user): void
{
    iniciarSesionUsuario($user);
    $_SESSION['admin'] = (int) $user['id'];
    $_SESSION['admin_nombre'] = (string) $user['nombre'];
    $_SESSION['admin_rol'] = (($user['rol'] ?? 'admin') === 'admin') ? 'admin' : 'agente';
    $_SESSION['admin_last_activity'] = time();
}

function usuarioWebActual(): ?array
{
    if (!empty($_SESSION['usuario'])) {
        return [
            'id' => (int) $_SESSION['usuario'],
            'nombre' => (string) ($_SESSION['usuario_nombre'] ?? ''),
            'rol' => (string) ($_SESSION['usuario_rol'] ?? 'agente'),
            'panel' => (int) ($_SESSION['usuario_panel'] ?? 0),
        ];
    }

    if (!empty($_SESSION['admin'])) {
        return [
            'id' => (int) $_SESSION['admin'],
            'nombre' => (string) ($_SESSION['admin_nombre'] ?? ''),
            'rol' => (string) ($_SESSION['admin_rol'] ?? 'admin'),
            'panel' => 1,
        ];
    }

    return null;
}

function usuarioWebPuedePanel(): bool
{
    $u = usuarioWebActual();

    return $u !== null && (int) ($u['panel'] ?? 0) === 1;
}

function cerrarSesionWeb(): void
{
    sesionWebIniciar();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
