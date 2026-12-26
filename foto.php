<?php
/** Entrega la versión ligera de una foto de /uploads: foto.php?w=800&f=uploads/... */
require_once __DIR__ . '/includes/fotos.php';

$f = is_string($_GET['f'] ?? null) ? $_GET['f'] : '';
$ancho = (int) ($_GET['w'] ?? 0);
$uploads = realpath(__DIR__ . '/uploads');
$origen = preg_match('~^uploads/(?!_mini/)[^\0]+\.(jpe?g|png|webp)$~i', $f) && !str_contains($f, '..')
    ? realpath(__DIR__ . '/' . $f)
    : false;

header('X-Content-Type-Options: nosniff');
if (!in_array($ancho, FOTO_ANCHOS, true) || !$uploads || !$origen
    || !str_starts_with($origen, $uploads . DIRECTORY_SEPARATOR) || !is_file($origen)) {
    http_response_code(404);
    exit;
}

$destino = __DIR__ . '/' . fotoMiniRuta($f, $ancho);
if (!is_file($destino) && !fotoCrearMini($origen, $destino, $ancho)) {
    header('Location: /' . implode('/', array_map('rawurlencode', explode('/', $f))), true, 302);
    exit;
}

header('Content-Type: image/webp');
header('Content-Length: ' . filesize($destino));
header('Cache-Control: public, max-age=604800');
readfile($destino);
