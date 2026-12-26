<?php

require_once __DIR__ . '/../includes/seguridad.php';

$envPath = __DIR__ . '/../.env';

if (!is_readable($envPath)) {
    error_log('Falta el archivo .env con los datos de la base de datos.');
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
    }
    die('El sitio no está disponible en este momento.');
}

foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    putenv(trim($key) . '=' . trim($value));
}

$host = getenv('DB_HOST') ?: 'localhost';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: '';

try {
    $conn = new mysqli($host, $user, $pass, $name);
} catch (mysqli_sql_exception $e) {
    error_log('Conexión MySQL: ' . $e->getMessage());
    $conn = null;
}

if ($conn === null || $conn->connect_error) {
    if (PHP_SAPI !== 'cli') {
        http_response_code(503);
    }
    die('El sitio no está disponible en este momento. Intenta de nuevo en unos minutos.');
}

$conn->set_charset('utf8mb4');

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../includes/site-config.php';
require_once __DIR__ . '/../includes/notificaciones.php';
siteConfigCargar($conn);
