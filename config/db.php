<?php

$envPath = __DIR__ . '/../.env';

if (!is_readable($envPath)) {
    die('No se encontró el archivo .env. Copia .env.example y configura la base de datos.');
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

$conn = new mysqli($host, $user, $pass, $name);

if ($conn->connect_error) {
    die('Error de conexión a MySQL. Revisa las credenciales en .env');
}

$conn->set_charset('utf8mb4');

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../includes/site-config.php';
siteConfigCargar($conn);
