#!/usr/bin/env php
<?php
/**
 * Actualización geográfica — cron anual o manual por CLI.
 * Hostinger: php /home/u287075625/domains/inmobijv.com/public_html/scripts/actualizar-geografia.php
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/config/db.php';
require_once $root . '/includes/geografia.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    fwrite(STDERR, "Error: sin conexión a base de datos.\n");
    exit(1);
}

geografiaEnsureTables($conn);
$stats = geografiaActualizarDesdeRemoto($conn, true);

if (!$stats['ok']) {
    fwrite(STDERR, ($stats['error'] ?? 'Error desconocido') . "\n");
    exit(1);
}

echo $stats['message'] . "\n";
exit(0);
