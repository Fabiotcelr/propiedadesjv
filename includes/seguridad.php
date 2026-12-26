<?php

declare(strict_types=1);

/**
 * Seguridad común: sesión, cabeceras, origen de los formularios y límite de intentos.
 * Se carga desde config/db.php, por lo que aplica a todo el sitio.
 */

const LOGIN_MAX_CUENTA = 5;      // fallos por correo + IP
const LOGIN_MAX_IP = 30;         // fallos por IP
const LOGIN_VENTANA = 900;       // 15 minutos
const REGISTRO_MAX_IP = 10;
const REGISTRO_VENTANA = 3600;
const CONTACTO_MAX_IP = 10;
const CONTACTO_VENTANA = 600;
const PASSWORD_MIN = 10;

function seguridadEsHttps(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function seguridadConfigurarSesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => seguridadEsHttps() || (bool) ini_get('session.cookie_secure'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function seguridadCabeceras(): void
{
    if (headers_sent()) {
        return;
    }
    $esAdmin = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/');
    // El panel conserva algunos scripts en línea (confirmaciones); la web pública no los necesita.
    $scripts = "'self' https://unpkg.com" . ($esAdmin ? " 'unsafe-inline'" : '');

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header(
        "Content-Security-Policy: default-src 'self'; script-src $scripts; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://unpkg.com; "
        . "font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob: https:; connect-src 'self'; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
    );
    if (seguridadEsHttps()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

/** ¿El POST viene de nuestra propia web? (protección CSRF para todos los formularios) */
function seguridadOrigenValido(): bool
{
    $sitio = (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
    if ($sitio !== '') {
        return in_array($sitio, ['same-origin', 'none'], true);
    }

    $origen = (string) ($_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '');
    if ($origen === '') {
        return false;
    }
    $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));

    return $host !== '' && strcasecmp((string) parse_url($origen, PHP_URL_HOST), (string) $host) === 0;
}

function seguridadVerificarPost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || seguridadOrigenValido()) {
        return;
    }
    http_response_code(403);
    if (str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Solicitud no permitida. Recarga la página.']);
    } else {
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Solicitud no permitida. Vuelve a la página e inténtalo de nuevo.';
    }
    exit;
}

function seguridadIp(): string
{
    // Solo REMOTE_ADDR: las cabeceras X-Forwarded-For las puede inventar el visitante.
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function seguridadAsegurarTabla(mysqli $conn): void
{
    static $hecho = false;
    if ($hecho) {
        return;
    }
    $conn->query(
        'CREATE TABLE IF NOT EXISTS intentos_acceso (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            clave CHAR(64) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_intentos_clave (clave, created_at),
            KEY idx_intentos_fecha (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=ascii'
    );
    $hecho = true;
}

function seguridadLimiteSuperado(mysqli $conn, string $clave, int $max, int $ventana): bool
{
    try {
        seguridadAsegurarTabla($conn);
        $hash = hash('sha256', $clave);
        $stmt = $conn->prepare(
            'SELECT COUNT(*) AS n FROM intentos_acceso WHERE clave = ? AND created_at > NOW() - INTERVAL ? SECOND'
        );
        $stmt->bind_param('si', $hash, $ventana);
        $stmt->execute();
        $n = (int) ($stmt->get_result()->fetch_assoc()['n'] ?? 0);
        $stmt->close();

        return $n >= $max;
    } catch (Throwable $e) {
        error_log('Límite de intentos no disponible: ' . $e->getMessage());

        return false;
    }
}

function seguridadRegistrarIntento(mysqli $conn, string $clave): void
{
    try {
        seguridadAsegurarTabla($conn);
        $hash = hash('sha256', $clave);
        $stmt = $conn->prepare('INSERT INTO intentos_acceso (clave) VALUES (?)');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $stmt->close();
        if (random_int(1, 50) === 1) {
            $conn->query('DELETE FROM intentos_acceso WHERE created_at < NOW() - INTERVAL 1 DAY');
        }
    } catch (Throwable $e) {
        error_log('No se registró el intento: ' . $e->getMessage());
    }
}

function seguridadClaveCuenta(string $email): string
{
    return 'login|' . seguridadIp() . '|' . strtolower(trim($email));
}

function seguridadLoginBloqueado(mysqli $conn, string $email): bool
{
    return seguridadLimiteSuperado($conn, seguridadClaveCuenta($email), LOGIN_MAX_CUENTA, LOGIN_VENTANA)
        || seguridadLimiteSuperado($conn, 'login|' . seguridadIp(), LOGIN_MAX_IP, LOGIN_VENTANA);
}

function seguridadLoginFallido(mysqli $conn, string $email): void
{
    seguridadRegistrarIntento($conn, seguridadClaveCuenta($email));
    seguridadRegistrarIntento($conn, 'login|' . seguridadIp());
}

function seguridadLoginCorrecto(mysqli $conn, string $email): void
{
    try {
        $hash = hash('sha256', seguridadClaveCuenta($email));
        $stmt = $conn->prepare('DELETE FROM intentos_acceso WHERE clave = ?');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $e) {
    }
}

/** Devuelve true si se puede guardar otro mensaje; lo contabiliza. */
function seguridadPermitirContacto(mysqli $conn): bool
{
    $clave = 'contacto|' . seguridadIp();
    if (seguridadLimiteSuperado($conn, $clave, CONTACTO_MAX_IP, CONTACTO_VENTANA)) {
        return false;
    }
    seguridadRegistrarIntento($conn, $clave);

    return true;
}

/** Clave privada del servidor para firmar los formularios. */
function antispamFirma(int $momento): string
{
    $secreto = hash('sha256', 'formularios|' . getenv('DB_NAME') . '|' . getenv('DB_PASS'));

    return hash_hmac('sha256', (string) $momento, $secreto);
}

/** Campos ocultos anti-bots: van dentro de cada formulario público. */
function renderAntispam(): void
{
    $t = time();
    echo '<input type="hidden" name="form_token" value="' . $t . '.' . antispamFirma($t) . '">'
        . '<div style="position:absolute;left:-9999px" aria-hidden="true">'
        . '<label>No llenar este campo <input type="text" name="confirma_dato" tabindex="-1" autocomplete="off"></label></div>';
}

/** ¿El formulario lo envió una persona desde nuestra página? */
function antispamFormularioValido(): bool
{
    if (($_POST['confirma_dato'] ?? null) !== '') {
        return false;
    }
    $partes = explode('.', is_string($_POST['form_token'] ?? null) ? $_POST['form_token'] : '', 2);
    if (count($partes) !== 2 || !ctype_digit($partes[0]) || !hash_equals(antispamFirma((int) $partes[0]), $partes[1])) {
        return false;
    }
    $edad = time() - (int) $partes[0];

    return $edad >= 2 && $edad <= 86400;
}

/** Contenido típico de spam: enlaces en el nombre, HTML, varios enlaces externos o texto cirílico. */
function antispamEsSpam(string $nombre, string $mensaje = ''): bool
{
    if (preg_match('~https?:|www\.|://|<[a-z/]|\[url~i', $nombre)) {
        return true;
    }
    if (preg_match('~<a\s|\[url|\[link~i', $mensaje) || preg_match('/\p{Cyrillic}{3,}/u', $nombre . ' ' . $mensaje)) {
        return true;
    }
    $externo = preg_replace('~https?://(www\.)?propiedadesjv\.com\S*~i', '', $mensaje) ?? $mensaje;

    return preg_match_all('~https?://~i', $externo) >= 2;
}

/** Mensaje de error si la contraseña es débil; null si es válida. */
function seguridadErrorPassword(string $password, string $email = ''): ?string
{
    if (mb_strlen($password) < PASSWORD_MIN) {
        return 'La contraseña debe tener al menos ' . PASSWORD_MIN . ' caracteres.';
    }
    if (strlen($password) > 72) {
        return 'La contraseña es demasiado larga (máximo 72 caracteres).';
    }
    if (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
        return 'La contraseña debe combinar letras y números.';
    }
    $min = mb_strtolower($password);
    $usuario = mb_strtolower((string) strstr($email, '@', true));
    foreach (['password', 'contrase', 'qwerty', '12345', 'propiedadesjv', 'inmobiliaria', 'admin'] as $comun) {
        if (str_contains($min, $comun)) {
            return 'La contraseña es demasiado fácil de adivinar. Elige otra.';
        }
    }
    if (strlen($usuario) >= 4 && str_contains($min, $usuario)) {
        return 'La contraseña no puede contener tu correo.';
    }

    return null;
}

/**
 * Comprueba que la cuenta de la sesión siga existiendo y que su contraseña no haya cambiado.
 *
 * @return array{id:int,nombre:string,rol:?string,acceso_panel:int}|null
 */
function seguridadCuentaVigente(mysqli $conn, int $id): ?array
{
    $stmt = $conn->prepare('SELECT id, nombre, rol, acceso_panel, password FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$u) {
        return null;
    }

    $huella = hash('sha256', (string) $u['password']);
    unset($u['password']);
    if (isset($_SESSION['password_huella']) && !hash_equals($_SESSION['password_huella'], $huella)) {
        return null;
    }
    $_SESSION['password_huella'] = $huella;

    return $u;
}

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    seguridadConfigurarSesion();
    seguridadCabeceras();
    seguridadVerificarPost();
}
